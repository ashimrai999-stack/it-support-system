<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use App\Services\ReportService;
use App\Services\SlaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SlaIntegrityTest extends TestCase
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

        $this->freezeTime();
    }

    private function slaTicket(array $attributes = [], array $dates = []): Ticket
    {
        $ticket = $this->makeTicket($this->requester, $attributes);

        if ($dates) {
            DB::table('tickets')->where('id', $ticket->id)->update($dates);
        }

        return $ticket->fresh();
    }

    private function overdueAssigned(): Ticket
    {
        return $this->slaTicket(
            ['status' => TicketStatus::Assigned, 'assigned_to' => $this->tech->id],
            [
                'created_at' => now()->subHours(5),
                'response_due_at' => now()->subHours(4),
                'resolution_due_at' => now()->subHour(),
            ]
        );
    }

    private function triage(Ticket $ticket, string $priority): void
    {
        $this->actingAs($this->admin)
            ->post(route('tickets.triage', $ticket), ['priority' => $priority, 'category_id' => $ticket->category_id])
            ->assertSessionHas('success');
    }

    // ---------- Finding 2: a breach is never erased ----------

    public function test_lowering_the_priority_does_not_erase_a_breach(): void
    {
        $ticket = $this->overdueAssigned();
        app(SlaService::class)->check();

        $ticket->refresh();
        $this->assertNotNull($ticket->sla_breached_at);
        $this->assertTrue($ticket->sla_ever_breached);

        $this->triage($ticket, 'low');

        $ticket->refresh();
        $this->assertSame(TicketPriority::Low, $ticket->priority);
        $this->assertNotNull($ticket->sla_breached_at);
        $this->assertNotNull($ticket->escalated_at);
        $this->assertSame('breached', $ticket->slaState());

        // The new deadline is far away, but finishing the ticket still counts as missed.
        Ticket::withoutEvents(fn () => $ticket->update(['status' => TicketStatus::Resolved, 'resolved_at' => now()]));

        $this->assertSame('missed', $ticket->fresh()->slaState());
    }

    public function test_a_breached_ticket_stays_in_the_overdue_filter_after_a_deadline_change(): void
    {
        $ticket = $this->overdueAssigned();
        app(SlaService::class)->check();
        $this->triage($ticket, 'low');

        $this->actingAs($this->admin)->get(route('tickets.index', ['sla' => 'overdue']))
            ->assertSee($ticket->ticket_number);
    }

    public function test_compliance_does_not_count_tickets_that_breached(): void
    {
        $clean = $this->slaTicket(
            ['status' => TicketStatus::Closed, 'resolved_at' => now()->subHour()],
            ['created_at' => now()->subHours(3), 'resolution_due_at' => now()]
        );
        $breached = $this->slaTicket(
            ['status' => TicketStatus::Closed, 'resolved_at' => now()->subHour(), 'sla_ever_breached' => true],
            ['created_at' => now()->subHours(3), 'resolution_due_at' => now()]
        );

        $this->assertSame('met', $clean->slaState());
        $this->assertSame('missed', $breached->slaState());

        $summary = app(ReportService::class)->slaSummary();

        $this->assertSame(2, $summary['finished']);
        $this->assertSame(1, $summary['met']);
        $this->assertSame(50.0, (float) $summary['compliance']);
    }

    public function test_changing_the_priority_restarts_the_clock_and_does_not_breach_at_once(): void
    {
        $ticket = $this->slaTicket(['priority' => TicketPriority::Medium], [
            'created_at' => now()->subHours(3),
            'response_due_at' => now()->addHour(),
            'resolution_due_at' => now()->addHours(21),
        ]);

        $this->triage($ticket, 'critical');

        $ticket->refresh();
        $this->assertSame(now()->addMinutes(30)->timestamp, $ticket->response_due_at->timestamp);
        $this->assertSame(now()->addMinutes(240)->timestamp, $ticket->resolution_due_at->timestamp);
        $this->assertSame('on_track', $ticket->slaState());

        $this->assertSame(['at_risk' => 0, 'breached' => 0], app(SlaService::class)->check());
        $this->assertNull($ticket->fresh()->escalated_at);
    }

    public function test_a_breach_not_yet_recorded_survives_a_priority_change(): void
    {
        Mail::fake();

        // Overdue, but the scheduled check has not run.
        $ticket = $this->overdueAssigned();
        $this->assertNull($ticket->sla_breached_at);

        $this->triage($ticket, 'low');

        $ticket->refresh();
        $this->assertTrue($ticket->sla_ever_breached);
        $this->assertNotNull($ticket->sla_breached_at);
        $this->assertSame('breached', $ticket->slaState());
        $this->assertTrue($ticket->histories()->where('note', 'like', 'SLA breached%')->exists());
    }

    // ---------- Finding 4: a reopened ticket gets a fresh window ----------

    public function test_a_reopened_ticket_is_not_escalated_at_once(): void
    {
        // Created two days ago, long past its deadline, and never had a first response recorded.
        $ticket = $this->slaTicket(
            ['status' => TicketStatus::Resolved, 'assigned_to' => $this->tech->id, 'resolved_at' => now()->subHour()],
            [
                'created_at' => now()->subHours(48),
                'response_due_at' => now()->subHours(47),
                'resolution_due_at' => now()->subHours(24),
            ]
        );
        $this->assertNull($ticket->first_response_at);

        $this->actingAs($this->admin)
            ->post(route('tickets.reopen', $ticket), ['reopen_reason' => 'It is still not working'])
            ->assertSessionHas('success');

        $ticket->refresh();

        $this->assertSame(TicketStatus::InProgress, $ticket->status);
        $this->assertNull($ticket->resolved_at);
        $this->assertSame(now()->addMinutes(1440)->timestamp, $ticket->resolution_due_at->timestamp);
        $this->assertSame(now()->timestamp, $ticket->sla_started_at->timestamp);
        $this->assertNull($ticket->sla_breached_at);
        $this->assertNotNull($ticket->first_response_at);
        $this->assertSame('on_track', $ticket->slaState());

        $this->assertSame(['at_risk' => 0, 'breached' => 0], app(SlaService::class)->check());
        $this->assertNull($ticket->fresh()->escalated_at);
    }

    public function test_reopening_after_a_late_finish_still_counts_as_missed(): void
    {
        $ticket = $this->slaTicket(
            ['status' => TicketStatus::Closed, 'assigned_to' => $this->tech->id, 'resolved_at' => now()->subHour(), 'closed_at' => now()],
            ['created_at' => now()->subHours(30), 'resolution_due_at' => now()->subHours(6)]
        );

        $this->actingAs($this->admin)
            ->post(route('tickets.reopen', $ticket), ['reopen_reason' => 'The problem came back'])
            ->assertSessionHas('success');

        $ticket->refresh();
        $this->assertSame(TicketStatus::Assigned, $ticket->status);
        $this->assertTrue($ticket->sla_ever_breached);

        // Finished again inside the new window: still missed, because the first finish was late.
        Ticket::withoutEvents(fn () => $ticket->update(['status' => TicketStatus::Resolved, 'resolved_at' => now()]));
        $this->assertSame('missed', $ticket->fresh()->slaState());
    }

    public function test_a_ticket_that_met_its_sla_can_meet_it_again_after_a_reopen(): void
    {
        $ticket = $this->slaTicket(
            ['status' => TicketStatus::Resolved, 'assigned_to' => $this->tech->id, 'resolved_at' => now()->subHour(), 'first_response_at' => now()->subHours(3)],
            ['created_at' => now()->subHours(3), 'resolution_due_at' => now()->addHours(5)]
        );

        $this->assertSame('met', $ticket->slaState());

        $this->actingAs($this->admin)
            ->post(route('tickets.reopen', $ticket), ['reopen_reason' => 'One more problem'])
            ->assertSessionHas('success');

        $ticket->refresh();
        $this->assertFalse($ticket->sla_ever_breached);

        Ticket::withoutEvents(fn () => $ticket->update(['status' => TicketStatus::Resolved, 'resolved_at' => now()->addHour()]));
        $this->assertSame('met', $ticket->fresh()->slaState());
    }
}
