<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketStatusHistory;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class TicketWorkflowService
{
    // Admin assigns or reassigns a ticket to a technician.
    public function assign(Ticket $ticket, User $technician, User $actor): Ticket
    {
        $this->ensureActiveTechnician($technician);

        return DB::transaction(function () use ($ticket, $technician, $actor) {
            $locked = $this->lock($ticket);
            $target = TicketStatus::Assigned;

            if ($locked->status !== $target && ! $locked->status->canTransitionTo($target)) {
                throw new DomainException("A {$locked->status->label()} ticket cannot be assigned.");
            }

            if ($locked->assigned_to === $technician->id) {
                throw new DomainException('This ticket is already assigned to that technician.');
            }

            $from = $locked->status;
            $oldName = $locked->assignee?->name;

            $locked->update([
                'assigned_to' => $technician->id,
                'status' => $target,
            ]);

            $note = $oldName
                ? "Reassigned from {$oldName} to {$technician->name}"
                : "Assigned to {$technician->name}";

            $this->record($locked, $from, $target, $actor, $note);

            return $locked;
        });
    }

    // Technician claims an open, unassigned ticket.
    public function claim(Ticket $ticket, User $technician): Ticket
    {
        $this->ensureActiveTechnician($technician);

        return DB::transaction(function () use ($ticket, $technician) {
            $locked = $this->lock($ticket);

            if ($locked->assigned_to !== null) {
                throw new DomainException('Sorry, this ticket was just taken by someone else.');
            }

            if ($locked->status !== TicketStatus::Open) {
                throw new DomainException("This ticket is now {$locked->status->label()} and can no longer be claimed.");
            }

            $locked->update([
                'assigned_to' => $technician->id,
                'status' => TicketStatus::Assigned,
                'first_response_at' => $locked->first_response_at ?? now(),
            ]);

            $this->record(
                $locked,
                TicketStatus::Open,
                TicketStatus::Assigned,
                $technician,
                "Claimed by {$technician->name}"
            );

            return $locked;
        });
    }

    // A technician was deactivated or given another role: hand every unfinished ticket back to the queue.
    public function releaseFrom(User $technician, User $actor): int
    {
        $unfinished = [TicketStatus::Assigned, TicketStatus::InProgress, TicketStatus::Waiting];
        $count = 0;

        $ids = Ticket::where('assigned_to', $technician->id)
            ->whereIn('status', $unfinished)
            ->pluck('id');

        foreach ($ids as $id) {
            $ticket = DB::transaction(function () use ($id, $technician, $actor, $unfinished) {
                $locked = Ticket::whereKey($id)->lockForUpdate()->first();

                // Checked again after the lock: the ticket may have just changed.
                if (! $locked
                    || $locked->assigned_to !== $technician->id
                    || ! in_array($locked->status, $unfinished, true)) {
                    return null;
                }

                $from = $locked->status;

                // A ticket that was waiting for the requester also gets its paused time back.
                $resume = $from === TicketStatus::Waiting
                    ? app(SlaService::class)->resumeShift($locked) + ['sla_paused_at' => null]
                    : [];

                $locked->update(['assigned_to' => null, 'status' => TicketStatus::Open] + $resume);

                $this->record(
                    $locked,
                    $from,
                    TicketStatus::Open,
                    $actor,
                    "Returned to the queue: {$technician->name} is no longer available"
                );

                return $locked;
            });

            if ($ticket) {
                $count++;
                app(NotificationService::class)->ticketReturnedToQueue($ticket, $technician);
            }
        }

        return $count;
    }

    // Assigned technician starts working: Assigned -> In Progress.
    public function start(Ticket $ticket, User $actor): Ticket
    {
        return DB::transaction(function () use ($ticket, $actor) {
            $locked = $this->lock($ticket);

            if ($locked->assigned_to !== $actor->id) {
                throw new DomainException('This ticket is not assigned to you.');
            }

            $this->transition($locked, TicketStatus::InProgress, $actor, 'Work started', [
                'started_at' => $locked->started_at ?? now(),
                'first_response_at' => $locked->first_response_at ?? now(),
            ]);

            return $locked;
        });
    }

    // Assigned technician resolves: In Progress -> Resolved.
    public function resolve(Ticket $ticket, User $actor, string $notes): Ticket
    {
        return DB::transaction(function () use ($ticket, $actor, $notes) {
            $locked = $this->lock($ticket);

            if ($locked->assigned_to !== $actor->id) {
                throw new DomainException('This ticket is not assigned to you.');
            }

            $this->transition($locked, TicketStatus::Resolved, $actor, 'Marked as resolved', [
                'resolved_at' => now(),
                'first_response_at' => $locked->first_response_at ?? now(),
                'resolution_notes' => $notes,
            ]);

            return $locked;
        });
    }

    // Admin closes a resolved ticket: Resolved -> Closed.
    public function close(Ticket $ticket, User $actor, ?string $note = null): Ticket
    {
        return DB::transaction(function () use ($ticket, $actor, $note) {
            $locked = $this->lock($ticket);

            $this->transition(
                $locked,
                TicketStatus::Closed,
                $actor,
                $note ? "Closed: {$note}" : 'Ticket closed',
                ['closed_at' => now()]
            );

            return $locked;
        });
    }

    // Admin reopens a ticket that was not really fixed.
    //   Resolved -> In Progress (goes back to the same technician)
    //   Closed   -> Assigned    (technician must start work again)
    // The ticket gets a NEW resolution window, so it is not escalated at once.
    public function reopen(Ticket $ticket, User $actor, string $reason): Ticket
    {
        return DB::transaction(function () use ($ticket, $actor, $reason) {
            $locked = $this->lock($ticket);

            $target = match ($locked->status) {
                TicketStatus::Resolved => TicketStatus::InProgress,
                TicketStatus::Closed => TicketStatus::Assigned,
                default => throw new DomainException("A {$locked->status->label()} ticket cannot be reopened."),
            };

            $this->transition($locked, $target, $actor, "Reopened: {$reason}", [
                'resolved_at' => null,
                'closed_at' => null,
            ] + app(SlaService::class)->freshWindow($locked));

            return $locked;
        });
    }

    // The technician (or admin) needs an answer: the SLA clock stops until the requester replies.
    public function pause(Ticket $ticket, User $actor, string $reason): Ticket
    {
        return DB::transaction(function () use ($ticket, $actor, $reason) {
            $locked = $this->lock($ticket);

            if ($locked->status !== TicketStatus::InProgress) {
                throw new DomainException('Only a ticket that is being worked on can wait for the requester.');
            }

            $this->transition($locked, TicketStatus::Waiting, $actor, "Waiting for requester: {$reason}", [
                'sla_paused_at' => now(),
            ]);

            return $locked;
        });
    }

    // Work starts again. The deadline moves later by the time that was spent waiting.
    public function resume(Ticket $ticket, User $actor, string $note = 'Work resumed'): Ticket
    {
        return DB::transaction(function () use ($ticket, $actor, $note) {
            $locked = $this->lock($ticket);

            if ($locked->status !== TicketStatus::Waiting) {
                throw new DomainException('This ticket is not waiting for the requester.');
            }

            $this->transition(
                $locked,
                TicketStatus::InProgress,
                $actor,
                $note,
                app(SlaService::class)->resumeShift($locked) + ['sla_paused_at' => null]
            );

            return $locked;
        });
    }

    // Admin (any active ticket) or the requester (own ticket, still Open) cancels.
    public function cancel(Ticket $ticket, User $actor, string $reason): Ticket
    {
        return DB::transaction(function () use ($ticket, $actor, $reason) {
            $locked = $this->lock($ticket);

            if ($actor->isTechnician()) {
                throw new DomainException('Technicians cannot cancel tickets.');
            }

            // Checked again AFTER the lock: a technician may have claimed it a moment ago.
            if ($actor->isRequester()
                && ($locked->requester_id !== $actor->id || $locked->status !== TicketStatus::Open)) {
                throw new DomainException('You can cancel only your own tickets that nobody has picked up yet.');
            }

            $this->transition($locked, TicketStatus::Cancelled, $actor, "Cancelled: {$reason}", [
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            return $locked;
        });
    }

    // Re-read the ticket and lock its row until the transaction ends.
    private function lock(Ticket $ticket): Ticket
    {
        return Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
    }

    // One place that enforces the state machine, saves the change and writes the history.
    private function transition(Ticket $ticket, TicketStatus $to, User $actor, ?string $note, array $extra = []): void
    {
        $from = $ticket->status;

        if (! $from->canTransitionTo($to)) {
            throw new DomainException("A {$from->label()} ticket cannot move to {$to->label()}.");
        }

        $ticket->update(['status' => $to] + $extra);

        $this->record($ticket, $from, $to, $actor, $note);
    }

    private function ensureActiveTechnician(User $user): void
    {
        if (! $user->isTechnician() || ! $user->isActive()) {
            throw new DomainException('The selected user is not an active technician.');
        }
    }

    private function record(Ticket $ticket, ?TicketStatus $from, TicketStatus $to, User $actor, ?string $note): void
    {
        TicketStatusHistory::create([
            'ticket_id' => $ticket->id,
            'from_status' => $from,
            'to_status' => $to,
            'changed_by' => $actor->id,
            'note' => $note,
        ]);
    }
}
