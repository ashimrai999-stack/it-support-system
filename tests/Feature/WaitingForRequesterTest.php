<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use App\Services\SlaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WaitingForRequesterTest extends TestCase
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

        Mail::fake();
        $this->freezeTime();
    }

    // A Critical ticket (24/7, so plain calendar time) that is being worked on, due in 240 minutes.
    private function working(array $attributes = [], array $dates = []): Ticket
    {
        $ticket = $this->makeTicket($this->requester, array_merge([
            'status' => TicketStatus::InProgress,
            'assigned_to' => $this->tech->id,
            'priority' => TicketPriority::Critical,
            'first_response_at' => now(),
            'started_at' => now(),
        ], $attributes));

        DB::table('tickets')->where('id', $ticket->id)->update(array_merge(
            ['resolution_due_at' => now()->addMinutes(240)],
            $dates
        ));

        return $ticket->fresh();
    }

    private function pause(Ticket $ticket, ?User $by = null, string $reason = 'Which printer model is it?')
    {
        return $this->actingAs($by ?? $this->tech)->post(route('tickets.pause', $ticket), ['pause_reason' => $reason]);
    }

    // ---------- The status ----------

    public function test_the_waiting_status_and_its_rules(): void
    {
        $this->assertTrue(TicketStatus::InProgress->canTransitionTo(TicketStatus::Waiting));
        $this->assertTrue(TicketStatus::Waiting->canTransitionTo(TicketStatus::InProgress));
        $this->assertTrue(TicketStatus::Waiting->canTransitionTo(TicketStatus::Cancelled));

        foreach ([TicketStatus::Open, TicketStatus::Assigned, TicketStatus::Resolved, TicketStatus::Closed] as $status) {
            $this->assertFalse(TicketStatus::Waiting->canTransitionTo($status));
        }

        foreach ([TicketStatus::Open, TicketStatus::Assigned] as $status) {
            $this->assertFalse($status->canTransitionTo(TicketStatus::Waiting));
        }

        $this->assertSame('Waiting for requester', TicketStatus::Waiting->label());
        $this->assertSame('waiting', TicketStatus::from('waiting')->value);
        $this->assertNotSame('', TicketStatus::Waiting->color());
    }

    // ---------- Pausing ----------

    public function test_a_technician_can_pause_a_ticket_with_a_reason(): void
    {
        $ticket = $this->working();

        $this->pause($ticket)->assertSessionHas('success');

        $ticket->refresh();
        $this->assertSame(TicketStatus::Waiting, $ticket->status);
        $this->assertSame(now()->timestamp, $ticket->sla_paused_at->timestamp);
        $this->assertDatabaseHas('ticket_status_histories', [
            'ticket_id' => $ticket->id,
            'from_status' => 'in_progress',
            'to_status' => 'waiting',
            'changed_by' => $this->tech->id,
        ]);
        $this->assertStringContainsString('Which printer model is it?', $ticket->histories()->first()->note);

        $this->assertSame(1, $this->requester->notifications()->count());
        $this->assertStringContainsString('needs more information', $this->requester->notifications()->first()->data['message']);
    }

    public function test_the_reason_is_required_and_only_the_right_people_can_pause(): void
    {
        $ticket = $this->working();

        $this->actingAs($this->tech);
        $this->post(route('tickets.pause', $ticket), [])->assertSessionHasErrors('pause_reason');
        $this->post(route('tickets.pause', $ticket), ['pause_reason' => 'no'])->assertSessionHasErrors('pause_reason');

        $this->pause($ticket, $this->requester)->assertForbidden();
        $this->pause($ticket, $this->makeUser(Role::Technician))->assertForbidden();

        $assigned = $this->working(['status' => TicketStatus::Assigned]);
        $open = $this->makeTicket($this->requester);
        $this->pause($assigned, $this->tech)->assertForbidden();
        $this->pause($assigned, $this->admin)->assertForbidden();
        $this->pause($open, $this->admin)->assertForbidden();

        $this->assertSame(TicketStatus::InProgress, $ticket->fresh()->status);

        $this->pause($ticket, $this->admin)->assertSessionHas('success');
        $this->assertSame(TicketStatus::Waiting, $ticket->fresh()->status);
    }

    public function test_a_paused_ticket_is_never_warned_or_escalated(): void
    {
        $ticket = $this->working([], ['resolution_due_at' => now()->addMinutes(10)]);

        $this->pause($ticket);
        $this->travel(120)->minutes();

        $this->assertSame(['at_risk' => 0, 'breached' => 0], app(SlaService::class)->check());

        $ticket->refresh();
        $this->assertSame('paused', $ticket->slaState());
        $this->assertNull($ticket->escalated_at);

        $this->actingAs($this->admin)->get(route('tickets.index', ['sla' => 'overdue']))
            ->assertDontSee($ticket->ticket_number);
    }

    // ---------- Resuming ----------

    public function test_resuming_moves_the_deadline_later_by_the_time_spent_waiting(): void
    {
        $t0 = now();
        $ticket = $this->working();

        $this->pause($ticket);
        $this->travel(90)->minutes();

        $this->actingAs($this->tech)->post(route('tickets.resume', $ticket))->assertSessionHas('success');

        $ticket->refresh();
        $this->assertSame(TicketStatus::InProgress, $ticket->status);
        $this->assertNull($ticket->sla_paused_at);
        $this->assertSame($t0->copy()->addMinutes(240 + 90)->timestamp, $ticket->resolution_due_at->timestamp);
        $this->assertSame($t0->copy()->addMinutes(90)->timestamp, $ticket->sla_started_at->timestamp);
        $this->assertSame('on_track', $ticket->slaState());
        $this->assertStringContainsString('Work resumed', $ticket->histories()->first()->note);
    }

    public function test_a_ticket_that_was_already_late_keeps_its_deadline(): void
    {
        $ticket = $this->working([], ['resolution_due_at' => now()->subHour()]);
        $due = $ticket->resolution_due_at;

        $this->pause($ticket);
        $this->travel(60)->minutes();
        $this->actingAs($this->tech)->post(route('tickets.resume', $ticket))->assertSessionHas('success');

        $this->assertSame($due->timestamp, $ticket->fresh()->resolution_due_at->timestamp);
        $this->assertSame(['at_risk' => 0, 'breached' => 1], app(SlaService::class)->check());
    }

    public function test_a_reply_from_the_requester_resumes_the_ticket(): void
    {
        $t0 = now();
        $ticket = $this->working();

        $this->pause($ticket);
        $this->travel(30)->minutes();

        $this->actingAs($this->requester)
            ->post(route('tickets.comments.store', $ticket), ['body' => 'It is a Canon printer.'])
            ->assertSessionHas('success');

        $ticket->refresh();
        $this->assertSame(TicketStatus::InProgress, $ticket->status);
        $this->assertNull($ticket->sla_paused_at);
        $this->assertSame($t0->copy()->addMinutes(240 + 30)->timestamp, $ticket->resolution_due_at->timestamp);
        $this->assertDatabaseHas('ticket_status_histories', [
            'ticket_id' => $ticket->id,
            'to_status' => 'in_progress',
            'changed_by' => $this->requester->id,
        ]);

        // The technician hears about the comment once, not twice.
        $this->assertSame(1, $this->tech->notifications()->count());
    }

    public function test_other_comments_do_not_resume_the_ticket(): void
    {
        $ticket = $this->working();
        $this->pause($ticket);

        $this->actingAs($this->tech)->post(route('tickets.comments.store', $ticket), ['body' => 'Still waiting for you.']);
        $this->post(route('tickets.comments.store', $ticket), ['body' => 'Staff only note', 'is_internal' => 1]);
        $this->actingAs($this->admin)->post(route('tickets.comments.store', $ticket), ['body' => 'Admin here.']);

        $this->assertSame(TicketStatus::Waiting, $ticket->fresh()->status);
    }

    public function test_only_the_assigned_technician_or_an_admin_can_resume(): void
    {
        $ticket = $this->working();
        $this->pause($ticket);

        $this->actingAs($this->makeUser(Role::Technician))->post(route('tickets.resume', $ticket))->assertForbidden();
        $this->actingAs($this->requester)->post(route('tickets.resume', $ticket))->assertForbidden();
        $this->assertSame(TicketStatus::Waiting, $ticket->fresh()->status);

        $notWaiting = $this->working();
        $this->actingAs($this->tech)->post(route('tickets.resume', $notWaiting))->assertForbidden();

        $this->actingAs($this->admin)->post(route('tickets.resume', $ticket))->assertSessionHas('success');
        $this->assertSame(TicketStatus::InProgress, $ticket->fresh()->status);
    }

    public function test_the_pause_works_in_working_hours(): void
    {
        $this->enableBusinessHours();
        $this->travelTo($this->at('2026-12-27 11:00'));

        $ticket = $this->makeTicket($this->requester, [
            'priority' => TicketPriority::High,
            'status' => TicketStatus::InProgress,
            'assigned_to' => $this->tech->id,
            'first_response_at' => now(),
            'started_at' => now(),
        ]);
        app(SlaService::class)->applyDueDates($ticket, true);
        $ticket->saveQuietly();

        $this->assertSame($this->at('2026-12-28 12:00')->timestamp, $ticket->fresh()->resolution_due_at->timestamp);

        // Paused on Sunday at 16:00 and resumed on Monday at 11:00: two working hours were lost.
        $this->travelTo($this->at('2026-12-27 16:00'));
        $this->pause($ticket)->assertSessionHas('success');

        $this->travelTo($this->at('2026-12-28 11:00'));
        $this->actingAs($this->tech)->post(route('tickets.resume', $ticket))->assertSessionHas('success');

        $ticket->refresh();
        $this->assertSame($this->at('2026-12-28 14:00')->timestamp, $ticket->resolution_due_at->timestamp);
        $this->assertSame($this->at('2026-12-27 13:00')->timestamp, $ticket->sla_started_at->timestamp);
        // The same share of time as before the pause: 5 of 8 working hours.
        $this->assertSame(63, $ticket->slaUsedPercent());
    }

    // ---------- Other parts of the system ----------

    public function test_a_waiting_ticket_goes_back_to_the_queue_when_its_technician_leaves(): void
    {
        $t0 = now();
        $ticket = $this->working();

        $this->pause($ticket);
        $this->travel(60)->minutes();

        $this->actingAs($this->admin)
            ->patch(route('admin.users.toggle-status', $this->tech))
            ->assertSessionHas('success', 'User is now inactive. 1 ticket(s) went back to the queue.');

        $ticket->refresh();
        $this->assertSame(TicketStatus::Open, $ticket->status);
        $this->assertNull($ticket->assigned_to);
        $this->assertNull($ticket->sla_paused_at);
        $this->assertSame($t0->copy()->addMinutes(240 + 60)->timestamp, $ticket->resolution_due_at->timestamp);
    }

    public function test_an_admin_can_cancel_a_waiting_ticket(): void
    {
        $ticket = $this->working();
        $this->pause($ticket);

        $this->actingAs($this->admin)
            ->post(route('tickets.cancel', $ticket), ['cancel_reason' => 'The requester never answered'])
            ->assertSessionHas('success');

        $this->assertSame(TicketStatus::Cancelled, $ticket->fresh()->status);
    }

    public function test_waiting_tickets_show_in_lists_filters_dashboards_and_reports(): void
    {
        $this->working(['title' => 'Alpha active ticket']);
        $this->working(['title' => 'Bravo waiting ticket', 'status' => TicketStatus::Waiting, 'sla_paused_at' => now()]);
        $this->makeTicket($this->requester, ['title' => 'Charlie closed ticket', 'status' => TicketStatus::Closed]);

        $this->actingAs($this->admin);

        // Unfinished first, then waiting, then finished.
        $this->get(route('tickets.index'))
            ->assertSeeInOrder(['Alpha active ticket', 'Bravo waiting ticket', 'Charlie closed ticket']);

        $this->get(route('tickets.index', ['status' => 'waiting']))
            ->assertSee('Bravo waiting ticket')
            ->assertDontSee('Alpha active ticket');

        $this->get(route('admin.reports.index'))->assertOk();

        $this->actingAs($this->tech)->get(route('technician.dashboard'))
            ->assertOk()
            ->assertSee('Bravo waiting ticket');
    }

    public function test_the_ticket_page_for_each_role(): void
    {
        $working = $this->working();
        $waiting = $this->working(['status' => TicketStatus::Waiting, 'sla_paused_at' => now()]);

        $this->actingAs($this->tech)->get(route('tickets.show', $working))->assertOk()->assertSee('Pause the clock');
        $this->get(route('tickets.show', $waiting))
            ->assertOk()
            ->assertSee('Resume work')
            ->assertSee('Clock paused since');

        $this->actingAs($this->requester)->get(route('tickets.show', $waiting))
            ->assertOk()
            ->assertSee('waiting for your reply')
            ->assertDontSee('Resume work')
            ->assertDontSee('Clock paused since');

        $this->get(route('tickets.show', $working))->assertDontSee('Pause the clock');
    }
}
