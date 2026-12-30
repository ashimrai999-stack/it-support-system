<?php

namespace App\Providers;

use App\Models\Article;
use App\Models\Attachment;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Setting;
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
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;
use App\Models\SlaHoliday;
use App\Services\SlaClock;

class AppServiceProvider extends ServiceProvider
{
        public function register(): void
    {
        // One calculator per request, so the schedule and the policies are read from the database only once.
        $this->app->scoped(SlaClock::class);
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
            Article::class,
            Setting::class,
            SlaHoliday::class,
        ] as $model) {
            $model::observe(AuditObserver::class);
        }

        // In-app notifications (the bell).
        Ticket::observe(NotificationObserver::class);
        Comment::observe(NotificationObserver::class);

        // E-mails for ticket created, assigned and closed.
        Ticket::observe(TicketEmailObserver::class);

        // The login page shows the help desk details and the public articles.
        View::composer('auth.login', function ($view) {
            try {
                $view->with('helpDesk', Setting::helpDesk())
                    ->with('helpArticles', Article::published()->publicOnly()->latest()->limit(5)->get());
            } catch (Throwable $e) {
                // Never let a help desk problem stop people from logging in.
                report($e);

                $view->with('helpDesk', Setting::DEFAULTS)->with('helpArticles', collect());
            }
        });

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
