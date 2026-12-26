<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class NotificationAuditTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $tech;

    private User $requester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->makeUser(Role::Admin);
        $this->tech = $this->makeUser(Role::Technician);
        $this->requester = $this->makeUser(Role::Requester);
    }

    private function createTicketThroughTheForm(): Ticket
    {
        $category = Category::create(['name' => 'Network', 'status' => 'active']);

        $this->actingAs($this->requester)->post(route('tickets.store'), [
            'title' => 'WiFi is down',
            'description' => 'There is no WiFi on the second floor.',
            'category_id' => $category->id,
            'priority' => 'high',
            'branch_id' => $this->branch()->id,
            'contact_phone' => '9800000000',
        ]);

        return Ticket::firstOrFail();
    }

    // ---------- Notifications ----------

    public function test_admins_are_told_about_a_new_ticket_but_not_the_requester(): void
    {
        $inactiveAdmin = $this->makeUser(Role::Admin, ['status' => 'inactive']);

        $ticket = $this->createTicketThroughTheForm();

        $this->assertSame(1, $this->admin->notifications()->count());
        $this->assertSame(0, $this->requester->notifications()->count());
        $this->assertSame(0, $inactiveAdmin->notifications()->count());
        $this->assertEquals($ticket->id, $this->admin->notifications()->first()->data['ticket_id']);
    }

    public function test_claiming_tells_the_requester_but_not_the_technician(): void
    {
        $ticket = $this->makeTicket($this->requester);

        $this->actingAs($this->tech)->post(route('tickets.claim', $ticket));

        $this->assertSame(1, $this->requester->notifications()->count());
        $this->assertSame(0, $this->tech->notifications()->count());
    }

    public function test_assigning_tells_the_technician_and_the_requester(): void
    {
        $ticket = $this->makeTicket($this->requester);

        $this->actingAs($this->admin)
            ->post(route('tickets.assign', $ticket), ['technician_id' => $this->tech->id]);

        $this->assertSame(1, $this->tech->notifications()->count());
        $this->assertSame(1, $this->requester->notifications()->count());
        $this->assertSame(0, $this->admin->notifications()->count());
    }

    public function test_resolving_tells_the_requester_and_the_admin(): void
    {
        $ticket = $this->makeTicket($this->requester, [
            'status' => TicketStatus::InProgress,
            'assigned_to' => $this->tech->id,
        ]);

        $this->actingAs($this->tech)->post(route('tickets.resolve', $ticket), [
            'resolution_notes' => 'Replaced the faulty cable.',
        ]);

        $this->assertSame(1, $this->requester->notifications()->count());
        $this->assertSame(1, $this->admin->notifications()->count());
        $this->assertSame(0, $this->tech->notifications()->count());
    }

    public function test_internal_notes_never_notify_the_requester(): void
    {
        $ticket = $this->makeTicket($this->requester, [
            'status' => TicketStatus::InProgress,
            'assigned_to' => $this->tech->id,
        ]);

        $this->actingAs($this->tech)->post(route('tickets.comments.store', $ticket), [
            'body' => 'Staff only', 'is_internal' => 1,
        ]);

        $this->assertSame(0, $this->requester->notifications()->count());
        $this->assertSame(1, $this->admin->notifications()->count());
    }

    public function test_a_user_can_read_only_their_own_notifications(): void
    {
        $this->createTicketThroughTheForm();
        $notification = $this->admin->notifications()->firstOrFail();

        // Another user cannot even find it.
        $this->actingAs($this->requester)
            ->post(route('notifications.read', $notification->id))
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect(route('tickets.show', $notification->data['ticket_id']));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_mark_all_as_read(): void
    {
        $this->createTicketThroughTheForm();
        $this->assertSame(1, $this->admin->unreadNotifications()->count());

        $this->actingAs($this->admin)->post(route('notifications.read-all'));

        $this->assertSame(0, $this->admin->unreadNotifications()->count());
    }

    // ---------- Audit log ----------

    public function test_creating_a_ticket_is_written_to_the_audit_log(): void
    {
        $ticket = $this->createTicketThroughTheForm();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'created',
            'auditable_type' => Ticket::class,
            'auditable_id' => $ticket->id,
            'user_id' => $this->requester->id,
        ]);
    }

    public function test_status_changes_are_logged_with_before_and_after(): void
    {
        $ticket = $this->makeTicket($this->requester);

        $this->actingAs($this->tech)->post(route('tickets.claim', $ticket));

        $log = AuditLog::where('ticket_id', $ticket->id)->where('action', 'updated')->latest('id')->firstOrFail();

        $this->assertSame('open', $log->old_values['status']);
        $this->assertSame('assigned', $log->new_values['status']);
        $this->assertEquals($this->tech->id, $log->user_id);
    }

    public function test_passwords_are_never_stored_in_the_audit_log(): void
    {
        $user = $this->makeUser(Role::Requester);

        $this->actingAs($this->admin);
        $user->update(['password' => 'brand-new-secret-123']);

        $log = AuditLog::where('auditable_type', User::class)
            ->where('auditable_id', $user->id)
            ->where('action', 'updated')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('[hidden]', $log->new_values['password']);
        $this->assertSame('[hidden]', $log->old_values['password']);
        $this->assertStringNotContainsString('brand-new-secret-123', AuditLog::all()->toJson());
    }

    public function test_logins_and_failed_logins_are_logged(): void
    {
        $user = $this->makeUser(Role::Requester, ['email' => 'log@test.com']);

        $this->post('/login', ['email' => 'log@test.com', 'password' => 'wrong-password']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'login_failed']);

        $this->post('/login', ['email' => 'log@test.com', 'password' => 'password']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'login', 'user_id' => $user->id]);
    }

    public function test_audit_logs_cannot_be_changed_or_deleted(): void
    {
        $log = app(AuditLogService::class)->log('created', 'Test entry');

        try {
            $log->update(['description' => 'Changed']);
            $this->fail('An audit log was changed.');
        } catch (LogicException) {
            $this->assertSame('Test entry', $log->fresh()->description);
        }

        try {
            $log->delete();
            $this->fail('An audit log was deleted.');
        } catch (LogicException) {
            $this->assertNotNull($log->fresh());
        }
    }

    public function test_the_activity_timeline_is_for_staff_only(): void
    {
        $ticket = $this->makeTicket($this->requester);

        $this->actingAs($this->admin)->get(route('tickets.show', $ticket))->assertSee('Activity timeline');
        $this->actingAs($this->tech)->get(route('tickets.show', $ticket))->assertSee('Activity timeline');
        $this->actingAs($this->requester)->get(route('tickets.show', $ticket))->assertDontSee('Activity timeline');
    }
}
