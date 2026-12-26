<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkflowTest extends TestCase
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

    public function test_a_technician_can_claim_an_open_ticket(): void
    {
        $ticket = $this->makeTicket($this->requester);

        $this->actingAs($this->tech)
            ->post(route('tickets.claim', $ticket))
            ->assertRedirect(route('tickets.show', $ticket));

        $ticket->refresh();
        $this->assertSame(TicketStatus::Assigned, $ticket->status);
        $this->assertEquals($this->tech->id, $ticket->assigned_to);
        $this->assertDatabaseHas('ticket_status_histories', [
            'ticket_id' => $ticket->id,
            'from_status' => 'open',
            'to_status' => 'assigned',
            'changed_by' => $this->tech->id,
        ]);
    }

    public function test_a_second_technician_cannot_claim_a_taken_ticket(): void
    {
        $ticket = $this->makeTicket($this->requester);
        $other = $this->makeUser(Role::Technician);

        $this->actingAs($this->tech)->post(route('tickets.claim', $ticket))->assertRedirect();
        $this->actingAs($other)->post(route('tickets.claim', $ticket))
            ->assertRedirect(route('technician.dashboard'))
            ->assertSessionHas('error', 'Sorry, this ticket was just taken by someone else.');

        $this->assertEquals($this->tech->id, $ticket->fresh()->assigned_to);
    }

    public function test_an_admin_can_assign_and_reassign(): void
    {
        $ticket = $this->makeTicket($this->requester);
        $second = $this->makeUser(Role::Technician);

        $this->actingAs($this->admin)
            ->post(route('tickets.assign', $ticket), ['technician_id' => $this->tech->id])
            ->assertSessionHas('success');
        $this->assertEquals($this->tech->id, $ticket->fresh()->assigned_to);

        $this->post(route('tickets.assign', $ticket), ['technician_id' => $second->id]);
        $this->assertEquals($second->id, $ticket->fresh()->assigned_to);
        $this->assertDatabaseHas('ticket_status_histories', [
            'ticket_id' => $ticket->id,
            'note' => "Reassigned from {$this->tech->name} to {$second->name}",
        ]);

        // Same technician again is refused.
        $this->post(route('tickets.assign', $ticket), ['technician_id' => $second->id])
            ->assertSessionHas('error');
    }

    public function test_a_ticket_cannot_be_assigned_to_an_inactive_technician_or_a_non_technician(): void
    {
        $ticket = $this->makeTicket($this->requester);
        $inactive = $this->makeUser(Role::Technician, ['status' => 'inactive']);

        $this->actingAs($this->admin);

        $this->post(route('tickets.assign', $ticket), ['technician_id' => $inactive->id])
            ->assertSessionHasErrors('technician_id');
        $this->post(route('tickets.assign', $ticket), ['technician_id' => $this->requester->id])
            ->assertSessionHasErrors('technician_id');

        $this->assertNull($ticket->fresh()->assigned_to);
    }

    public function test_only_an_admin_can_assign(): void
    {
        $ticket = $this->makeTicket($this->requester);

        $this->actingAs($this->tech)
            ->post(route('tickets.assign', $ticket), ['technician_id' => $this->tech->id])
            ->assertForbidden();
        $this->actingAs($this->requester)
            ->post(route('tickets.assign', $ticket), ['technician_id' => $this->tech->id])
            ->assertForbidden();
    }

    public function test_the_full_life_cycle_from_claim_to_close(): void
    {
        $ticket = $this->makeTicket($this->requester);

        $this->actingAs($this->tech);
        $this->post(route('tickets.claim', $ticket));
        $this->post(route('tickets.start', $ticket));
        $this->post(route('tickets.work-logs.store', $ticket), [
            'description' => 'Replaced the toner cartridge',
            'minutes_spent' => 30,
        ]);
        $this->post(route('tickets.resolve', $ticket), [
            'resolution_notes' => 'Toner replaced and a test page printed.',
        ]);

        $ticket->refresh();
        $this->assertSame(TicketStatus::Resolved, $ticket->status);
        $this->assertNotNull($ticket->started_at);
        $this->assertNotNull($ticket->resolved_at);
        $this->assertSame('Toner replaced and a test page printed.', $ticket->resolution_notes);
        $this->assertSame(1, $ticket->workLogs()->count());

        $this->actingAs($this->admin)->post(route('tickets.close', $ticket), ['note' => 'Confirmed with the user']);

        $ticket->refresh();
        $this->assertSame(TicketStatus::Closed, $ticket->status);
        $this->assertNotNull($ticket->closed_at);
        $this->assertSame(4, $ticket->histories()->count());
    }

    public function test_only_the_assigned_technician_can_work_on_the_ticket(): void
    {
        $ticket = $this->makeTicket($this->requester, [
            'status' => TicketStatus::Assigned,
            'assigned_to' => $this->tech->id,
        ]);
        $other = $this->makeUser(Role::Technician);

        $this->actingAs($other)->post(route('tickets.start', $ticket))->assertForbidden();
        $this->actingAs($this->admin)->post(route('tickets.start', $ticket))->assertForbidden();
        $this->assertSame(TicketStatus::Assigned, $ticket->fresh()->status);
    }

    public function test_work_logs_and_resolving_have_rules(): void
    {
        $ticket = $this->makeTicket($this->requester, [
            'status' => TicketStatus::InProgress,
            'assigned_to' => $this->tech->id,
        ]);

        $this->actingAs($this->tech);

        $this->post(route('tickets.work-logs.store', $ticket), ['description' => 'x', 'minutes_spent' => 0])
            ->assertSessionHasErrors('minutes_spent');

        $this->post(route('tickets.resolve', $ticket), ['resolution_notes' => 'short'])
            ->assertSessionHasErrors('resolution_notes');

        $this->assertSame(TicketStatus::InProgress, $ticket->fresh()->status);
    }

    public function test_actions_that_do_not_fit_the_current_status_are_blocked(): void
    {
        $open = $this->makeTicket($this->requester);
        $cancelled = $this->makeTicket($this->requester, ['status' => TicketStatus::Cancelled]);

        // An open ticket cannot be closed or started.
        $this->actingAs($this->admin)->post(route('tickets.close', $open))->assertForbidden();
        $this->actingAs($this->tech)->post(route('tickets.start', $open))->assertForbidden();

        // A cancelled ticket is final.
        $this->actingAs($this->admin)
            ->post(route('tickets.assign', $cancelled), ['technician_id' => $this->tech->id])
            ->assertForbidden();
        $this->post(route('tickets.reopen', $cancelled), ['reopen_reason' => 'Try again please'])
            ->assertForbidden();
    }

    public function test_an_admin_can_reopen_resolved_and_closed_tickets(): void
    {
        $resolved = $this->makeTicket($this->requester, [
            'status' => TicketStatus::Resolved,
            'assigned_to' => $this->tech->id,
            'resolved_at' => now(),
        ]);
        $closed = $this->makeTicket($this->requester, [
            'status' => TicketStatus::Closed,
            'assigned_to' => $this->tech->id,
            'closed_at' => now(),
        ]);

        $this->actingAs($this->admin);

        $this->post(route('tickets.reopen', $resolved), ['reopen_reason' => 'Still not printing'])
            ->assertSessionHas('success');
        $this->assertSame(TicketStatus::InProgress, $resolved->fresh()->status);
        $this->assertNull($resolved->fresh()->resolved_at);

        $this->post(route('tickets.reopen', $closed), ['reopen_reason' => 'Problem came back'])
            ->assertSessionHas('success');
        $this->assertSame(TicketStatus::Assigned, $closed->fresh()->status);
        $this->assertNull($closed->fresh()->closed_at);
    }

    public function test_reopening_and_cancelling_need_a_reason(): void
    {
        $resolved = $this->makeTicket($this->requester, [
            'status' => TicketStatus::Resolved,
            'assigned_to' => $this->tech->id,
        ]);
        $open = $this->makeTicket($this->requester);

        $this->actingAs($this->admin);

        $this->post(route('tickets.reopen', $resolved), ['reopen_reason' => ''])
            ->assertSessionHasErrors('reopen_reason');
        $this->post(route('tickets.cancel', $open), ['cancel_reason' => 'no'])
            ->assertSessionHasErrors('cancel_reason');

        $this->assertSame(TicketStatus::Open, $open->fresh()->status);
    }

    public function test_cancel_rules_for_admin_and_requester(): void
    {
        $other = $this->makeUser(Role::Requester);

        $mineOpen = $this->makeTicket($this->requester);
        $mineAssigned = $this->makeTicket($this->requester, [
            'status' => TicketStatus::Assigned,
            'assigned_to' => $this->tech->id,
        ]);
        $adminCancels = $this->makeTicket($this->requester, [
            'status' => TicketStatus::InProgress,
            'assigned_to' => $this->tech->id,
        ]);

        $reason = ['cancel_reason' => 'Not needed any more'];

        // A requester can cancel only their own ticket that is still open.
        $this->actingAs($other)->post(route('tickets.cancel', $mineOpen), $reason)->assertForbidden();
        $this->actingAs($this->requester)->post(route('tickets.cancel', $mineAssigned), $reason)->assertForbidden();
        $this->post(route('tickets.cancel', $mineOpen), $reason)->assertSessionHas('success');
        $this->assertSame(TicketStatus::Cancelled, $mineOpen->fresh()->status);
        $this->assertSame('Not needed any more', $mineOpen->fresh()->cancellation_reason);

        // A technician cannot cancel. An admin can cancel an active ticket.
        $this->actingAs($this->tech)->post(route('tickets.cancel', $adminCancels), $reason)->assertForbidden();
        $this->actingAs($this->admin)->post(route('tickets.cancel', $adminCancels), $reason)->assertSessionHas('success');
        $this->assertSame(TicketStatus::Cancelled, $adminCancels->fresh()->status);
    }
}
