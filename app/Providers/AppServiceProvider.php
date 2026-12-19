<?php

namespace App\Providers;

use App\Models\Attachment;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WorkLog;
use App\Observers\AuditObserver;
use App\Observers\NotificationObserver;
use App\Observers\TicketEmailObserver;
use App\Services\AuditLogService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Log every create, update and delete on these models.
        foreach ([
            User::class,
            Branch::class,
            Category::class,
            Ticket::class,
            Comment::class,
            WorkLog::class,
            Attachment::class,
        ] as $model) {
            $model::observe(AuditObserver::class);
        }

        // In-app notifications (the bell).
        Ticket::observe(NotificationObserver::class);
        Comment::observe(NotificationObserver::class);

        // E-mails for ticket created, assigned and closed.
        Ticket::observe(TicketEmailObserver::class);

        // Log logins, logouts and failed logins.
        Event::listen(Login::class, function (Login $event) {
            app(AuditLogService::class)->log(
                'login',
                "{$event->user->name} logged in",
                $event->user,
                userId: $event->user->getKey()
            );
        });

        Event::listen(Logout::class, function (Logout $event) {
            if ($event->user) {
                app(AuditLogService::class)->log(
                    'logout',
                    "{$event->user->name} logged out",
                    $event->user,
                    userId: $event->user->getKey()
                );
            }
        });

        Event::listen(Failed::class, function (Failed $event) {
            $email = $event->credentials['email'] ?? 'unknown';

            app(AuditLogService::class)->log(
                'login_failed',
                "Failed login attempt for {$email}"
            );
        });
    }
}