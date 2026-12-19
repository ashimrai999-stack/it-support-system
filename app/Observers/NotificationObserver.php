<?php

namespace App\Observers;

use App\Models\Comment;
use App\Models\Ticket;
use App\Services\NotificationService;
use Illuminate\Database\Eloquent\Model;

class NotificationObserver
{
    public function __construct(private NotificationService $notifications)
    {
    }

    public function created(Model $model): void
    {
        if ($model instanceof Comment) {
            $this->notifications->commentAdded($model);
        }
    }

    public function updated(Model $model): void
    {
        if (! $model instanceof Ticket) {
            return;
        }

        // The ticket number is written right after a ticket is created, so this is "ticket created".
        if ($model->wasChanged('ticket_number') && $model->getRawOriginal('ticket_number') === null) {
            $this->notifications->ticketCreated($model);

            return;
        }

        if ($model->wasChanged(['status', 'assigned_to'])) {
            $this->notifications->ticketChanged($model);
        }
    }
}