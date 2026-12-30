<?php

namespace App\Services;

use App\Enums\TicketPriority;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Models\TicketStatusHistory;
use Illuminate\Support\Facades\DB;

class SlaService
{
    // Statuses in which the SLA clock is running. A ticket waiting for the requester is paused.
    public const ACTIVE = ['open', 'assigned', 'in_progress'];

    // A ticket is "at risk" once this share of its target time has been used.
    public const WARN_AT = 0.75;

    // Sets the two due dates from the policy of the ticket's priority (new tickets).
    public function applyDueDates(Ticket $ticket, bool $force = false): void
    {
        if (! $force && $ticket->resolution_due_at !== null) {
            return;
        }

        $policy = $this->policyFor($ticket);

        if (! $policy) {
            return;
        }

        $this->setDueDates($ticket, $policy, $ticket->created_at ? $ticket->created_at->copy() : now());
    }

    // Staff changed the priority: the SLA clock restarts from now with the new targets.
    // A breach that was already recorded is NOT cleared.
    public function reschedule(Ticket $ticket): void
    {
        $policy = $this->policyFor($ticket);

        if (! $policy) {
            return;
        }

        $now = now();

        $this->setDueDates($ticket, $policy, $now);
        $ticket->sla_started_at = $now;
        $ticket->sla_warned_at = null;
    }

    // A reopened ticket gets a new resolution window from now. Earlier lateness is remembered.
    public function freshWindow(Ticket $ticket): array
    {
        $finished = $ticket->resolved_at ?? $ticket->closed_at;

        $finishedLate = $finished !== null
            && $ticket->resolution_due_at !== null
            && $finished->gt($ticket->resolution_due_at);

        $window = [
            // Finishing late counts as a missed SLA for good, even though the window starts again.
            'sla_ever_breached' => $ticket->sla_ever_breached || $finishedLate,
            'sla_warned_at' => null,
            'sla_breached_at' => null,
            'sla_started_at' => now(),
            'sla_paused_at' => null,
            // A reopened ticket was answered before, so it can never miss the first-response target.
            'first_response_at' => $ticket->first_response_at ?? $finished ?? now(),
        ];

        $policy = $this->policyFor($ticket);

        if ($policy) {
            $window['resolution_due_at'] = app(SlaClock::class)->addSeconds(
                now(),
                $policy->resolution_minutes * 60,
                (bool) $policy->business_hours_only
            );
        }

        return $window;
    }

    // The ticket was waiting for the requester and work starts again.
    // The deadline moves later by the time that was lost (working time for working-hours priorities).
    public function resumeShift(Ticket $ticket): array
    {
        $pausedAt = $ticket->sla_paused_at;
        $due = $ticket->resolution_due_at;

        if ($pausedAt === null || $due === null) {
            return [];
        }

        // A ticket that was already late when it was paused keeps its deadline: the lateness already happened.
        if ($due->lte($pausedAt)) {
            return [];
        }

        $clock = app(SlaClock::class);
        $business = $clock->isBusinessFor($ticket->priority);
        $lost = $clock->secondsBetween($pausedAt, now(), $business);

        if ($lost <= 0) {
            return [];
        }

        $start = $ticket->sla_started_at ?? $ticket->created_at;

        return [
            'resolution_due_at' => $clock->addSeconds($due, $lost, $business),
            'sla_started_at' => $clock->addSeconds($start, $lost, $business),
        ];
    }

    // Gives unfinished tickets that have no due dates their dates (old tickets).
    public function backfill(): int
    {
        $count = 0;

        Ticket::query()
            ->whereIn('status', self::ACTIVE)
            ->whereNull('resolution_due_at')
            ->chunkById(100, function ($tickets) use (&$count) {
                foreach ($tickets as $ticket) {
                    $this->applyDueDates($ticket);

                    if ($ticket->resolution_due_at !== null) {
                        $ticket->saveQuietly();
                        $count++;
                    }
                }
            });

        return $count;
    }

    // Counts the deadlines of unfinished tickets again with the current working hours.
    // Breaches that were already recorded stay.
    public function recalculate(): int
    {
        $count = 0;

        Ticket::query()
            ->whereIn('status', self::ACTIVE)
            ->chunkById(100, function ($tickets) use (&$count) {
                foreach ($tickets as $ticket) {
                    $policy = $this->policyFor($ticket);

                    if (! $policy) {
                        continue;
                    }

                    $this->setDueDates($ticket, $policy, $ticket->sla_started_at ?? $ticket->created_at);
                    $ticket->saveQuietly();
                    $count++;
                }
            });

        return $count;
    }

    // Run by the scheduler: warn about tickets at risk, escalate the breached ones.
    public function check(): array
    {
        $atRisk = 0;
        $breached = 0;

        Ticket::query()
            ->whereIn('status', self::ACTIVE)
            ->whereNotNull('resolution_due_at')
            ->whereNull('sla_breached_at')
            ->chunkById(100, function ($tickets) use (&$atRisk, &$breached) {
                foreach ($tickets as $ticket) {
                    $state = $ticket->slaState();

                    if ($state === 'breached' && $this->escalate($ticket)) {
                        $breached++;
                    } elseif ($state === 'at_risk' && $ticket->sla_warned_at === null && $this->warn($ticket)) {
                        $atRisk++;
                    }
                }
            });

        return ['at_risk' => $atRisk, 'breached' => $breached];
    }


    // Escalate a ticket straight away if it is already past a target, instead of waiting for the scheduler.
    // A breach that is already recorded is not escalated twice.
    public function escalateIfOverdue(Ticket $ticket): bool
    {
        if (! in_array($ticket->status->value, self::ACTIVE, true)
            || $ticket->sla_breached_at !== null
            || $ticket->slaState() !== 'breached') {
            return false;
        }

        return $this->escalate($ticket);
    }


    private function setDueDates(Ticket $ticket, SlaPolicy $policy, $start): void
    {
        $clock = app(SlaClock::class);
        $business = (bool) $policy->business_hours_only;

        $ticket->response_due_at = $clock->addSeconds($start, $policy->response_minutes * 60, $business);
        $ticket->resolution_due_at = $clock->addSeconds($start, $policy->resolution_minutes * 60, $business);
    }

    private function escalate(Ticket $ticket): bool
    {
        $done = DB::transaction(function () use ($ticket) {
            // Lock the row so two runs can never escalate the same ticket twice.
            $locked = Ticket::whereKey($ticket->id)->lockForUpdate()->first();

            if (! $locked || $locked->sla_breached_at !== null
                || ! in_array($locked->status->value, self::ACTIVE, true)) {
                return false;
            }

            $reason = $locked->resolution_due_at && now()->gt($locked->resolution_due_at)
                ? 'resolution'
                : 'first response';

            $locked->forceFill([
                'sla_breached_at' => now(),
                'sla_ever_breached' => true,
                'escalated_at' => now(),
            ])->save();

            TicketStatusHistory::create([
                'ticket_id' => $locked->id,
                'from_status' => $locked->status,
                'to_status' => $locked->status,
                'changed_by' => null,
                'note' => "SLA breached: the {$reason} target was missed. Escalated to the administrators.",
            ]);

            return true;
        });

        if ($done) {
            app(NotificationService::class)->slaBreached($ticket->fresh());
        }

        return $done;
    }

    private function warn(Ticket $ticket): bool
    {
        $done = DB::transaction(function () use ($ticket) {
            $locked = Ticket::whereKey($ticket->id)->lockForUpdate()->first();

            if (! $locked || $locked->sla_warned_at !== null || $locked->sla_breached_at !== null
                || ! in_array($locked->status->value, self::ACTIVE, true)) {
                return false;
            }

            $percent = $locked->slaUsedPercent();

            $locked->forceFill(['sla_warned_at' => now()])->save();

            TicketStatusHistory::create([
                'ticket_id' => $locked->id,
                'from_status' => $locked->status,
                'to_status' => $locked->status,
                'changed_by' => null,
                'note' => "SLA warning: {$percent}% of the target time has been used.",
            ]);

            return true;
        });

        if ($done) {
            app(NotificationService::class)->slaAtRisk($ticket->fresh());
        }

        return $done;
    }

    private function policyFor(Ticket $ticket): ?SlaPolicy
    {
        $priority = $ticket->priority instanceof TicketPriority
            ? $ticket->priority->value
            : (string) $ticket->priority;

        return SlaPolicy::where('priority', $priority)->first();
    }
}