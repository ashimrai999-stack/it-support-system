<?php

use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\HelpSettingController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SlaPolicyController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ChangePasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuestTicketController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\TicketAttachmentController;
use App\Http\Controllers\TicketCommentController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketReviewController;
use App\Http\Controllers\TicketTriageController;
use App\Http\Controllers\TicketWorkController;
use App\Http\Controllers\TicketWorkflowController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\SlaHolidayController;




// Redirect visitors to login and authenticated users to home
Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'home' : 'login');
});

// Public registration and password reset are disabled.
// Only administrators can create user accounts.
Auth::routes(['register' => false, 'reset' => false]);

// Public: Guest ticket submission without an account.
// Daily limit (10 tickets per device) is handled inside the controller.
Route::post('/raise-ticket', [GuestTicketController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('guest.tickets.store');

// Public help desk knowledge base
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/help', [HelpController::class, 'index'])->name('help.index');
    Route::get('/help/{article}', [HelpController::class, 'show'])->name('help.show');
});

// Authenticated routes
Route::middleware('auth')->group(function () {

    Route::get('/home', [HomeController::class, 'index'])->name('home');

    // Change password
    Route::get('/account/password', [ChangePasswordController::class, 'edit'])
        ->name('account.password.edit');

    Route::put('/account/password', [ChangePasswordController::class, 'update'])
        ->middleware('throttle:10,1')
        ->name('account.password.update');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');

    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])
        ->name('notifications.read-all');

    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])
        ->name('notifications.read');

    // Tickets
    Route::get('/tickets', [TicketController::class, 'index'])
        ->name('tickets.index');

    Route::middleware('role:requester')->group(function () {

        Route::get('/tickets/create', [TicketController::class, 'create'])
            ->name('tickets.create');

        Route::post('/tickets', [TicketController::class, 'store'])
            ->middleware('throttle:20,1')
            ->name('tickets.store');
    });

    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])
        ->name('tickets.show');

    // Assign and claim tickets
    Route::post('/tickets/{ticket}/assign', [TicketWorkflowController::class, 'assign'])
        ->middleware('role:admin')
        ->name('tickets.assign');

    Route::post('/tickets/{ticket}/claim', [TicketWorkflowController::class, 'claim'])
        ->middleware('role:technician')
        ->name('tickets.claim');

    // Technician work
    Route::post('/tickets/{ticket}/start', [TicketWorkController::class, 'start'])
        ->middleware('role:technician')
        ->name('tickets.start');

    Route::post('/tickets/{ticket}/work-logs', [TicketWorkController::class, 'storeWorkLog'])
        ->middleware('role:technician')
        ->name('tickets.work-logs.store');

    Route::post('/tickets/{ticket}/resolve', [TicketWorkController::class, 'resolve'])
        ->middleware('role:technician')
        ->name('tickets.resolve');



    Route::post('/tickets/{ticket}/pause', [TicketWorkController::class, 'pause'])
        ->middleware('role:admin,technician')->name('tickets.pause');
    Route::post('/tickets/{ticket}/resume', [TicketWorkController::class, 'resume'])
        ->middleware('role:admin,technician')->name('tickets.resume');



    // Admin review and requester cancellation
    Route::post('/tickets/{ticket}/close', [TicketReviewController::class, 'close'])
        ->middleware('role:admin')
        ->name('tickets.close');

    Route::post('/tickets/{ticket}/reopen', [TicketReviewController::class, 'reopen'])
        ->middleware('role:admin')
        ->name('tickets.reopen');

    Route::post('/tickets/{ticket}/cancel', [TicketReviewController::class, 'cancel'])
        ->middleware('role:admin,requester')
        ->name('tickets.cancel');

    Route::post('/tickets/{ticket}/triage', [TicketTriageController::class, 'update'])
        ->middleware('role:admin,technician')->name('tickets.triage');

    // Comments and attachments
    Route::post('/tickets/{ticket}/comments', [TicketCommentController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('tickets.comments.store');

    Route::post('/tickets/{ticket}/attachments', [TicketAttachmentController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('tickets.attachments.store');

    Route::get('/attachments/{attachment}', [TicketAttachmentController::class, 'download'])
        ->name('attachments.download');

    // Admin area
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {

        Route::get('/dashboard', [DashboardController::class, 'admin'])
            ->name('dashboard');

        Route::resource('branches', BranchController::class)->except('show');
        Route::resource('categories', CategoryController::class)->except('show');

        Route::resource('users', UserController::class)->except(['show', 'destroy']);

        Route::patch('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])
            ->name('users.toggle-status');

        // Knowledge base management
        Route::resource('articles', ArticleController::class)->except('show');

        Route::get('help-settings', [HelpSettingController::class, 'edit'])
            ->name('help-settings.edit');

        Route::put('help-settings', [HelpSettingController::class, 'update'])
            ->name('help-settings.update');

        // Audit logs and reports
        Route::get('audit-logs', [AuditLogController::class, 'index'])
            ->name('audit-logs.index');

        Route::get('sla-policies', [SlaPolicyController::class, 'edit'])->name('sla.edit');
        Route::put('sla-policies', [SlaPolicyController::class, 'update'])->name('sla.update');

        Route::post('sla-holidays', [SlaHolidayController::class, 'store'])->name('sla.holidays.store');
        Route::delete('sla-holidays/{holiday}', [SlaHolidayController::class, 'destroy'])->name('sla.holidays.destroy');


        Route::get('reports', [ReportController::class, 'index'])
            ->name('reports.index');

        Route::get('reports/export', [ReportController::class, 'export'])
            ->name('reports.export');
    });

    // Technician area
    Route::middleware('role:technician')->prefix('technician')->name('technician.')->group(function () {

        Route::get('/dashboard', [DashboardController::class, 'technician'])
            ->name('dashboard');
    });

    // Requester area
    Route::middleware('role:requester')->prefix('requester')->name('requester.')->group(function () {

        Route::get('/dashboard', [DashboardController::class, 'requester'])
            ->name('dashboard');
    });
});

Route::get('/attachments/{attachment}/preview', [TicketAttachmentController::class, 'preview'])
    ->middleware('auth')
    ->name('attachments.preview');
