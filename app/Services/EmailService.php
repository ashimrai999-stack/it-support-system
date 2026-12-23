<?php

namespace App\Services;

use App\Mail\AccountChangedMail;
use App\Mail\TicketAssignedMail;
use App\Mail\TicketClosedMail;
use App\Mail\TicketCreatedMail;
use App\Models\Ticket;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EmailService
{
    // 1. New ticket: confirmation to the requester (a guest gets it at their own address).
    public function ticketCreated(Ticket $ticket): void
    {
        $this->afterSave($ticket, function (Ticket $t) {
            $this->deliverToRequester($t, new TicketCreatedMail($t));
        });
    }

    // 2. Admin assigned or reassigned the ticket: email the technician.
    public function ticketAssigned(Ticket $ticket): void
    {
        $technicianId = $ticket->assigned_to;

        $this->afterSave($ticket, function (Ticket $t) use ($technicianId) {
            $technician = User::find($technicianId);

            if ($technician) {
                $this->deliver($technician, new TicketAssignedMail($t, $technician));
            }
        });
    }

    // 3. Ticket closed: email the requester (or the guest) and the technician.
    public function ticketClosed(Ticket $ticket): void
    {
        $this->afterSave($ticket, function (Ticket $t) {
            $this->deliverToRequester($t, new TicketClosedMail($t, false));
            $this->deliver($t->assignee, new TicketClosedMail($t, true));
        });
    }

    // 4. Admin created an account. $temporaryPassword is the one the admin typed.
    public function accountCreated(User $user, ?string $temporaryPassword = null): void
    {
        $this->deliver($user, new AccountChangedMail($user, 'created', $temporaryPassword));
    }

    // 5. Password changed. Pass $temporaryPassword ONLY when an admin set it for someone else.
    public function passwordChanged(User $user, bool $byAdmin = false, ?string $temporaryPassword = null): void
    {
        $this->deliver($user, new AccountChangedMail(
            $user,
            $byAdmin ? 'reset_by_admin' : 'changed_by_user',
            $byAdmin ? $temporaryPassword : null
        ));
    }

    // Waits until the database transaction has been committed, then re-reads the ticket
    // (fresh data, with its relations) and sends. If the transaction rolls back, nothing is sent.
    private function afterSave(Ticket $ticket, Closure $send): void
    {
        $id = $ticket->getKey();

        DB::afterCommit(function () use ($id, $send) {
            try {
                $fresh = Ticket::with(['requester', 'assignee', 'category', 'branch'])->find($id);

                if ($fresh) {
                    $send($fresh);
                }
            } catch (Throwable $e) {
                Log::error('Ticket email failed: ' . $e->getMessage());
            }
        });
    }

    // A guest ticket belongs to a hidden system account, so its mail goes to the
    // email the visitor typed. Any other ticket goes to the requester's account.
    private function deliverToRequester(Ticket $ticket, Mailable $mail): void
    {
        if ($ticket->is_guest) {
            $this->deliverToAddress($ticket->guest_email, $mail);

            return;
        }

        $this->deliver($ticket->requester, $mail);
    }

    private function deliver(?User $user, Mailable $mail): void
    {
        // Never email a missing or inactive user.
        if (! $user || ! $user->isActive()) {
            return;
        }

        $this->deliverToAddress($user->email, $mail);
    }

    private function deliverToAddress(?string $email, Mailable $mail): void
    {
        if (blank($email)) {
            return;
        }

        try {
            // Sent right now (not queued), so a password never sits in the jobs table.
            Mail::to($email)->send($mail);
        } catch (Throwable $e) {
            // A mail problem must never break the ticket action.
            Log::error("Email to {$email} failed: " . $e->getMessage());
        }
    }
}