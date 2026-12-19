<?php

namespace App\Mail;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class TicketAssignedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Ticket $ticket, public User $technician)
    {
    }

    public function envelope(): Envelope
    {
        // squish() removes line breaks, so a title can never break the subject line.
        $title = (string) Str::of($this->ticket->title)->squish()->limit(60);

        return new Envelope(
            subject: "[{$this->ticket->ticket_number}] Assigned to you: {$title}",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.ticket-assigned');
    }
}