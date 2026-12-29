<?php

namespace App\Services;

use App\Enums\TicketPriority;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Models\TicketStatusHistory;
use Illuminate\Support\Facades\DB;

class SlaService
{
    // Statuses in which the SLA clock is running.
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

        $start = $ticket->created_at ? $ticket->created_at->copy() : now();

        $ticket->response_due_at = $start->copy()->addMinutes($policy->response_minutes);
        $ticket->resolution_due_at = $start->copy()->addMinutes($policy->resolution_minutes);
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

        $ticket->response_due_at = $now->copy()->addMinutes($policy->response_minutes);
        $ticket->resolution_due_at = $now->copy()->addMinutes($policy->resolution_minutes);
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
            // A reopened ticket was answered before, so it can never miss the first-response target.
            'first_response_at' => $ticket->first_response_at ?? $finished ?? now(),
        ];

        $policy = $this->policyFor($ticket);

        if ($policy) {
            $window['resolution_due_at'] = now()->addMinutes($policy->resolution_minutes);
        }

        return $window;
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


    // Records a breach that has happened but that the scheduler has not picked up yet.
    public function escalateIfOverdue(Ticket $ticket): void
    {
        $current = $ticket->fresh();

        if ($current->slaState() === 'breached') {
            $this->escalate($current);
        }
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