<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketNotification;
use Illuminate\Support\Str;

class NotificationService
{
    // A new ticket was created: tell the admins.
    public function ticketCreated(Ticket $ticket): void
    {
        $title = Str::limit($ticket->title, 60);

        // Tell the admins when the requester asked for more urgency than was granted.
        $note = ($ticket->needsTriage() && $ticket->requested_priority !== $ticket->priority)
            ? " (requested {$ticket->requested_priority->label()}, please triage)"
            : '';

        $this->send($this->admins(), $ticket, "New ticket {$ticket->ticket_number}: {$title}{$note}", 'primary');
    }

    // The status or the assigned technician changed.
    public function ticketChanged(Ticket $ticket): void
    {
        $actor = auth()->user();
        $actorName = $actor?->name ?? 'System';
        $ref = $ticket->ticket_number;

        $old = $ticket->getRawOriginal('status');
        $new = $ticket->status->value;

        // Fresh queries on purpose: relations loaded earlier can still hold the OLD technician.
        $requester = User::find($ticket->requester_id);
        $assignee = $ticket->assigned_to ? User::find($ticket->assigned_to) : null;

        switch ($new) {
            case 'assigned':
                if ($old === 'closed') {
                    $this->send([$assignee, $requester], $ticket, "Ticket {$ref} was reopened by {$actorName}", 'warning');
                } elseif ($ticket->wasChanged('assigned_to')) {
                    if ($old === 'open' && $actor?->isTechnician()) {
                        // A technician claimed it.
                        $this->send([$requester], $ticket, "{$actorName} picked up your ticket {$ref}", 'info');
                    } else {
                        // An admin assigned or reassigned it.
                        $previousId = $ticket->getRawOriginal('assigned_to');
                        $previous = $previousId ? User::find($previousId) : null;

                        $this->send([$assignee], $ticket, "Ticket {$ref} was assigned to you", 'info');
                        $this->send([$previous], $ticket, "Ticket {$ref} was reassigned to someone else", 'secondary');
                        $this->send([$requester], $ticket, "Your ticket {$ref} was assigned to ".($assignee?->name ?? 'a technician'), 'info');
                    }
                }
                break;

                       case 'waiting':
                $this->send([$requester], $ticket, "{$actorName} needs more information on {$ref}. Please reply.", 'warning');
                break;

            case 'in_progress':
                if ($old === 'waiting') {
                    // Work resumed: the requester's comment or the staff member already told the right people.
                    break;
                }

                if ($old === 'resolved') {
                    $this->send([$assignee, $requester], $ticket, "Ticket {$ref} was reopened by {$actorName}", 'warning');
                } else {
                    $this->send([$requester], $ticket, "Work has started on your ticket {$ref}", 'warning');
                }
                break;

                
            case 'resolved':
                $this->send([$requester], $ticket, "Your ticket {$ref} was resolved. Please check the result.", 'success');
                $this->send($this->admins(), $ticket, "Ticket {$ref} was resolved and is waiting for your review", 'success');
                break;

            case 'closed':
                $this->send([$requester, $assignee], $ticket, "Ticket {$ref} was closed", 'secondary');
                break;

            case 'cancelled':
                $this->send([$requester, $assignee], $ticket, "Ticket {$ref} was cancelled by {$actorName}", 'dark');
                break;
        }
    }

    // Someone wrote a comment or an internal note.
    public function commentAdded(Comment $comment): void
    {
        $ticket = $comment->ticket;
        $author = $comment->user;
        $ref = $ticket->ticket_number;

        $assignee = $ticket->assigned_to ? User::find($ticket->assigned_to) : null;

        if ($comment->is_internal) {
            $this->send(
                [$assignee, ...$this->admins()],
                $ticket,
                "{$author->name} added an internal note on {$ref}",
                'warning'
            );

            return;
        }

        $this->send(
            [User::find($ticket->requester_id), $assignee],
            $ticket,
            "{$author->name} commented on {$ref}",
            'primary'
        );
    }

    // A ticket went back to the queue because its technician left.
    public function ticketReturnedToQueue(Ticket $ticket, User $technician): void
    {
        $this->send(
            $this->admins(),
            $ticket,
            "Ticket {$ticket->ticket_number} went back to the queue because {$technician->name} is no longer available",
            'warning'
        );
    }

    // A ticket has used most of its SLA time.
    public function slaAtRisk(Ticket $ticket): void
    {
        $assignee = $ticket->assigned_to ? User::find($ticket->assigned_to) : null;

        $this->send(
            $assignee ? [$assignee] : $this->admins(),
            $ticket,
            "Ticket {$ticket->ticket_number} is close to its SLA deadline",
            'warning'
        );
    }

    // A ticket missed an SLA target and was escalated.
    public function slaBreached(Ticket $ticket): void
    {
        $assignee = $ticket->assigned_to ? User::find($ticket->assigned_to) : null;

        $this->send(
            [$assignee, ...$this->admins()],
            $ticket,
            "SLA breached on {$ticket->ticket_number}. The ticket was escalated.",
            'danger'
        );
    }

    private function admins(): array
    {
        return User::where('role', 'admin')->where('status', 'active')->get()->all();
    }

    // Sends to each person once, never to the person who did the action, never to inactive users.
    private function send(iterable $users, Ticket $ticket, string $message, string $color): void
    {
        $actorId = auth()->id();

        collect($users)
            ->filter()
            ->unique('id')
            ->reject(fn (User $u) => $u->id === $actorId || ! $u->isActive())
            ->each(fn (User $u) => $u->notify(new TicketNotification($ticket, $message, $color)));
    }
}
