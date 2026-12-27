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

    // Sets the two due dates from the policy of the ticket's priority.
    public function applyDueDates(Ticket $ticket, bool $force = false): void
    {
        if (! $force && $ticket->resolution_due_at !== null) {
            return;
        }

        $priority = $ticket->priority instanceof TicketPriority
            ? $ticket->priority->value
            : (string) $ticket->priority;

        $policy = SlaPolicy::where('priority', $priority)->first();

        if (! $policy) {
            return;
        }

        $start = $ticket->created_at ? $ticket->created_at->copy() : now();

        $ticket->response_due_at = $start->copy()->addMinutes($policy->response_minutes);
        $ticket->resolution_due_at = $start->copy()->addMinutes($policy->resolution_minutes);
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

            $locked->forceFill(['sla_breached_at' => now(), 'escalated_at' => now()])->save();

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
}
