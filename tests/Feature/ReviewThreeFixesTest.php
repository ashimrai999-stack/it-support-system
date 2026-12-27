<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReviewThreeFixesTest extends TestCase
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

    private function userForm(User $user, array $overrides = []): array
    {
        return array_merge([
            'name' => $user->name,
            'email' => $user->email,
            'phone' => '9800000000',
            'role' => $user->role->value,
            'branch_id' => $this->branch()->id,
            'status' => $user->status,
            'password' => '',
            'password_confirmation' => '',
        ], $overrides);
    }

    // ---------- R3-2 ----------

    public function test_the_sessions_migration_is_safe_on_a_database_that_already_has_the_tables(): void
    {
        $files = glob(database_path('migrations/*_create_sessions_and_password_reset_tokens_tables.php'));
        $this->assertCount(1, $files);

        // The tables exist already (RefreshDatabase ran every migration). Running it again must not fail.
        $migration = require $files[0];
        $migration->up();

        $this->assertTrue(Schema::hasTable('sessions'));
        $this->assertTrue(Schema::hasTable('password_reset_tokens'));
    }

    // ---------- R3-4 ----------

    public function test_a_ticket_taken_by_someone_else_says_so(): void
    {
        $other = $this->makeUser(Role::Technician);
        $ticket = $this->makeTicket($this->requester, ['status' => TicketStatus::Assigned, 'assigned_to' => $other->id]);

        $this->actingAs($this->tech)->post(route('tickets.claim', $ticket))
            ->assertRedirect(route('technician.dashboard'))
            ->assertSessionHas('error', 'Sorry, this ticket was just taken by someone else.');
    }

    public function test_a_ticket_that_is_already_mine_says_so(): void
    {
        $ticket = $this->makeTicket($this->requester, ['status' => TicketStatus::InProgress, 'assigned_to' => $this->tech->id]);

        $this->actingAs($this->tech)->post(route('tickets.claim', $ticket))
            ->assertSessionHas('error', 'This ticket is already assigned to you.');
    }

    public function test_a_finished_ticket_says_what_its_status_is(): void
    {
        $other = $this->makeUser(Role::Technician);
        $cancelled = $this->makeTicket($this->requester, ['status' => TicketStatus::Cancelled]);
        $closed = $this->makeTicket($this->requester, ['status' => TicketStatus::Closed, 'assigned_to' => $other->id]);

        $this->actingAs($this->tech);

        $this->post(route('tickets.claim', $cancelled))
            ->assertSessionHas('error', 'This ticket is Cancelled and can no longer be claimed.');
        $this->post(route('tickets.claim', $closed))
            ->assertSessionHas('error', 'This ticket is Closed and can no longer be claimed.');

        $this->assertNull($cancelled->fresh()->assigned_to);
    }

    public function test_claiming_an_open_ticket_still_works(): void
    {
        $ticket = $this->makeTicket($this->requester);

        $this->actingAs($this->tech)->post(route('tickets.claim', $ticket))
            ->assertRedirect(route('tickets.show', $ticket))
            ->assertSessionHas('success');

        $this->assertEquals($this->tech->id, $ticket->fresh()->assigned_to);
    }

    // ---------- B3 ----------

    public function test_deactivating_a_technician_returns_their_unfinished_tickets_to_the_queue(): void
    {
        $otherAdmin = $this->makeUser(Role::Admin);
        $otherTech = $this->makeUser(Role::Technician);

        $assigned = $this->makeTicket($this->requester, ['status' => TicketStatus::Assigned, 'assigned_to' => $this->tech->id]);
        $working = $this->makeTicket($this->requester, [
            'status' => TicketStatus::InProgress, 'assigned_to' => $this->tech->id, 'started_at' => now(),
        ]);
        $resolved = $this->makeTicket($this->requester, [
            'status' => TicketStatus::Resolved, 'assigned_to' => $this->tech->id, 'resolved_at' => now(),
        ]);
        $closed = $this->makeTicket($this->requester, ['status' => TicketStatus::Closed, 'assigned_to' => $this->tech->id]);
        $theirs = $this->makeTicket($this->requester, ['status' => TicketStatus::Assigned, 'assigned_to' => $otherTech->id]);

        $this->actingAs($this->admin)
            ->patch(route('admin.users.toggle-status', $this->tech))
            ->assertSessionHas('success', 'User is now inactive. 2 ticket(s) went back to the queue.');

        foreach ([$assigned, $working] as $ticket) {
            $ticket->refresh();
            $this->assertSame(TicketStatus::Open, $ticket->status);
            $this->assertNull($ticket->assigned_to);
            $this->assertDatabaseHas('ticket_status_histories', [
                'ticket_id' => $ticket->id,
                'to_status' => 'open',
                'changed_by' => $this->admin->id,
            ]);
        }

        // Finished tickets stay with the technician as a record. Other people's tickets are untouched.
        $this->assertEquals($this->tech->id, $resolved->fresh()->assigned_to);
        $this->assertSame(TicketStatus::Resolved, $resolved->fresh()->status);
        $this->assertEquals($this->tech->id, $closed->fresh()->assigned_to);
        $this->assertEquals($otherTech->id, $theirs->fresh()->assigned_to);
        $this->assertSame(TicketStatus::Assigned, $theirs->fresh()->status);

        // The other admin is told once per ticket. The admin who did it is not told about their own action.
        $this->assertSame(2, $otherAdmin->notifications()->count());
        $this->assertSame(0, $this->admin->notifications()->count());
    }

    public function test_giving_a_technician_another_role_returns_their_tickets_too(): void
    {
        $ticket = $this->makeTicket($this->requester, ['status' => TicketStatus::InProgress, 'assigned_to' => $this->tech->id]);

        $this->actingAs($this->admin)
            ->put(route('admin.users.update', $this->tech), $this->userForm($this->tech, ['role' => 'requester']))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', 'User updated. 1 ticket(s) went back to the queue.');

        $this->assertNull($ticket->fresh()->assigned_to);
        $this->assertSame(TicketStatus::Open, $ticket->fresh()->status);
    }

    public function test_editing_a_technician_without_changing_role_or_status_keeps_their_tickets(): void
    {
        $ticket = $this->makeTicket($this->requester, ['status' => TicketStatus::Assigned, 'assigned_to' => $this->tech->id]);

        $this->actingAs($this->admin)
            ->put(route('admin.users.update', $this->tech), $this->userForm($this->tech, ['name' => 'Renamed Tech']))
            ->assertSessionHas('success', 'User updated.');

        $this->assertEquals($this->tech->id, $ticket->fresh()->assigned_to);
        $this->assertSame(TicketStatus::Assigned, $ticket->fresh()->status);
    }

    public function test_a_returned_ticket_can_be_claimed_by_another_technician_and_reactivating_gives_nothing_back(): void
    {
        $other = $this->makeUser(Role::Technician);
        $ticket = $this->makeTicket($this->requester, ['status' => TicketStatus::Assigned, 'assigned_to' => $this->tech->id]);

        $this->actingAs($this->admin)->patch(route('admin.users.toggle-status', $this->tech));
        $this->patch(route('admin.users.toggle-status', $this->tech));
        $this->assertSame('active', $this->tech->fresh()->status);
        $this->assertNull($ticket->fresh()->assigned_to);

        $this->actingAs($other)->post(route('tickets.claim', $ticket))
            ->assertRedirect(route('tickets.show', $ticket));

        $this->assertEquals($other->id, $ticket->fresh()->assigned_to);
    }

    public function test_deactivating_a_requester_does_not_touch_any_ticket(): void
    {
        $ticket = $this->makeTicket($this->requester, ['status' => TicketStatus::Assigned, 'assigned_to' => $this->tech->id]);

        $this->actingAs($this->admin)
            ->patch(route('admin.users.toggle-status', $this->requester))
            ->assertSessionHas('success', 'User is now inactive.');

        $this->assertEquals($this->tech->id, $ticket->fresh()->assigned_to);
    }
}
