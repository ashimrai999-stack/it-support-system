<?php

namespace App\Policies;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{


    // Admin, or the assigned technician, can pause a ticket that is being worked on.
    public function pause(User $user, Ticket $ticket): bool
    {
        return $ticket->status === TicketStatus::InProgress
            && ($user->isAdmin() || $this->isAssignedTechnician($user, $ticket));
    }

    // ...and resume it again.
    public function resume(User $user, Ticket $ticket): bool
    {
        return $ticket->status === TicketStatus::Waiting
            && ($user->isAdmin() || $this->isAssignedTechnician($user, $ticket));
    }

    // Admin, or the assigned technician, can change the priority and category of an unfinished ticket.
    public function triage(User $user, Ticket $ticket): bool
    {
        $unfinished = in_array($ticket->status, [
            TicketStatus::Open,
            TicketStatus::Assigned,
            TicketStatus::InProgress,
        ], true);

        return $unfinished && ($user->isAdmin() || $this->isAssignedTechnician($user, $ticket));
    }

    // A requester can open only their own tickets.
    // Admin and technician can open any ticket.
    public function view(User $user, Ticket $ticket): bool
    {
        if ($user->isRequester()) {
            return $ticket->requester_id === $user->id;
        }

        return true;
    }

    // Only an admin can assign or reassign, and only while the ticket is active.
    public function assign(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin()
            && in_array($ticket->status, [
                TicketStatus::Open,
                TicketStatus::Assigned,
                TicketStatus::InProgress,
            ], true);
    }

    // A technician can claim only an open ticket that nobody has.
    public function claim(User $user, Ticket $ticket): bool
    {
        return $user->isTechnician()
            && $user->isActive()
            && $ticket->status === TicketStatus::Open
            && $ticket->assigned_to === null;
    }

    // The assigned technician starts work on an Assigned ticket.
    public function start(User $user, Ticket $ticket): bool
    {
        return $this->isAssignedTechnician($user, $ticket)
            && $ticket->status === TicketStatus::Assigned;
    }

    // Work logs can be added only while the ticket is In Progress.
    public function logWork(User $user, Ticket $ticket): bool
    {
        return $this->isAssignedTechnician($user, $ticket)
            && $ticket->status === TicketStatus::InProgress;
    }

    public function resolve(User $user, Ticket $ticket): bool
    {
        return $this->logWork($user, $ticket);
    }

    // Admin reviews a resolved ticket and closes it.
    public function close(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin() && $ticket->status === TicketStatus::Resolved;
    }

    // Admin sends a resolved or closed ticket back for more work.
    public function reopen(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin()
            && in_array($ticket->status, [TicketStatus::Resolved, TicketStatus::Closed], true);
    }

    // Admin can cancel any active ticket.
    // A requester can cancel only their own ticket while it is still Open.
    public function cancel(User $user, Ticket $ticket): bool
    {
        if ($user->isAdmin()) {
            return in_array($ticket->status, [
                TicketStatus::Open,
                TicketStatus::Assigned,
                TicketStatus::InProgress,
                TicketStatus::Waiting,

            ], true);
        }

        return $user->isRequester()
            && $ticket->requester_id === $user->id
            && $ticket->status === TicketStatus::Open;
    }

    // Requester (own ticket), assigned technician and admin can comment,
    // but not on closed or cancelled tickets.
    public function comment(User $user, Ticket $ticket): bool
    {
        if (in_array($ticket->status, [TicketStatus::Closed, TicketStatus::Cancelled], true)) {
            return false;
        }

        return match (true) {
            $user->isAdmin() => true,
            $user->isTechnician() => $ticket->assigned_to === $user->id,
            default => $ticket->requester_id === $user->id,
        };
    }

    public function attach(User $user, Ticket $ticket): bool
    {
        return $this->comment($user, $ticket);
    }

    private function isAssignedTechnician(User $user, Ticket $ticket): bool
    {
        return $user->isTechnician()
            && $user->isActive()
            && $ticket->assigned_to === $user->id;
    }
}
