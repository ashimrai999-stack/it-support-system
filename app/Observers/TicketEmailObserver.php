<?php

namespace App\Observers;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Services\EmailService;

class TicketEmailObserver
{
    public function __construct(private EmailService $emails)
    {
    }

    public function updated(Ticket $ticket): void
    {
        // The ticket number is written right after a ticket is created: "ticket created".
        if ($ticket->wasChanged('ticket_number') && $ticket->getRawOriginal('ticket_number') === null) {
            $this->emails->ticketCreated($ticket);

            return;
        }

        // Only an ADMIN assigning sends this email. A technician claiming a ticket does not.
        if ($ticket->wasChanged('assigned_to')
            && $ticket->assigned_to !== null
            && auth()->user()?->isAdmin()) {
            $this->emails->ticketAssigned($ticket);
        }

        if ($ticket->wasChanged('status') && $ticket->status === TicketStatus::Closed) {
            $this->emails->ticketClosed($ticket);
        }
    }
}