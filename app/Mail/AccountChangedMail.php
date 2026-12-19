<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccountChangedMail extends Mailable
{
    use Queueable, SerializesModels;

    // $reason is one of: created, reset_by_admin, changed_by_user
    // $temporaryPassword is filled only when an admin sets the password.
    public function __construct(
        public User $user,
        public string $reason,
        public ?string $temporaryPassword = null,
    ) {
    }

    public function envelope(): Envelope
    {
        $app = config('app.name');

        return new Envelope(
            subject: match ($this->reason) {
                'created' => "Your {$app} account is ready",
                'reset_by_admin' => "Your {$app} password was reset",
                default => "Your {$app} password was changed",
            },
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.account-changed');
    }
}