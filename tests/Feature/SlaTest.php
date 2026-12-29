<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Models\User;
use App\Services\ReportService;
use App\Services\SlaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SlaTest extends TestCase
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

        // Time stands still, so every minute count below is exact.
        $this->freezeTime();
    }

    // A ticket made directly, then given exact dates.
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

    private function ticketForm(string $priority = 'critical'): array
    {
        $category = Category::firstOrCreate(['name' => 'Network'], ['status' => 'active']);

        return [
            'title' => 'WiFi is down',
            'description' => 'There is no WiFi on the second floor.',
            'category_id' => $category->id,
            'priority' => $priority,
            'branch_id' => $this->branch()->id,
            'contact_phone' => '9800000000',
        ];
    }

    // ---------- Targets and due dates ----------

    public function test_the_default_targets_are_installed(): void
    {
        $this->assertSame(4, SlaPolicy::count());

        $critical = SlaPolicy::where('priority', 'critical')->firstOrFail();
        $this->assertSame(30, $critical->response_minutes);
        $this->assertSame(240, $critical->resolution_minutes);

        $low = SlaPolicy::where('priority', 'low')->firstOrFail();
        $this->assertSame(480, $low->response_minutes);
        $this->assertSame(4320, $low->resolution_minutes);
    }

    public function test_a_new_ticket_gets_due_dates_from_its_priority(): void
    {
        Mail::fake();

        // A requester asks for Critical, but it is handled as High: 60 minutes / 480 minutes.
        $this->actingAs($this->requester)
            ->post(route('tickets.store'), $this->ticketForm('critical'))
            ->assertRedirect();

        $ticket = Ticket::firstOrFail();

        $this->assertSame(now()->addMinutes(60)->timestamp, $ticket->response_due_at->timestamp);
        $this->assertSame(now()->addMinutes(480)->timestamp, $ticket->resolution_due_at->timestamp);
        $this->assertNull($ticket->first_response_at);
    }

    public function test_a_guest_ticket_gets_due_dates_too(): void
    {
        Mail::fake();

        $this->post(route('guest.tickets.store'), $this->ticketForm('low') + [
            'guest_name' => 'Visitor One',
            'guest_email' => 'visitor@test.com',
            'website' => '',
        ])->assertRedirect(route('login'));

        $ticket = Ticket::firstOrFail();

        $this->assertSame(now()->addMinutes(480)->timestamp, $ticket->response_due_at->timestamp);
        $this->assertSame(now()->addMinutes(4320)->timestamp, $ticket->resolution_due_at->timestamp);
    }

    public function test_an_admin_can_change_the_targets_and_new_tickets_use_them(): void
    {
        Mail::fake();

        $payload = [
            'response' => ['low' => 480, 'medium' => 240, 'high' => 60, 'critical' => 20],
            'resolution' => ['low' => 4320, 'medium' => 1440, 'high' => 360, 'critical' => 120],
        ];

        $this->actingAs($this->admin)->get(route('admin.sla.edit'))->assertOk()->assertSee('SLA targets');
        $this->put(route('admin.sla.update'), $payload)->assertRedirect(route('admin.sla.edit'));

        $this->assertSame(20, SlaPolicy::where('priority', 'critical')->value('response_minutes'));
        $this->assertSame(4, SlaPolicy::count());

        $this->actingAs($this->requester)->post(route('tickets.store'), $this->ticketForm('high'));

        $this->assertSame(
            now()->addMinutes(360)->timestamp,
            Ticket::firstOrFail()->resolution_due_at->timestamp
        );
    }

    public function test_the_target_form_is_validated_and_only_admins_can_use_it(): void
    {
        $payload = [
            'response' => ['low' => 480, 'medium' => 240, 'high' => 60, 'critical' => 30],
            'resolution' => ['low' => 4320, 'medium' => 1440, 'high' => 480, 'critical' => 10],
        ];

        $this->actingAs($this->admin)->put(route('admin.sla.update'), $payload)
            ->assertSessionHasErrors('resolution.critical');

        $payload['resolution']['critical'] = 240;
        $payload['response']['low'] = 0;

        $this->put(route('admin.sla.update'), $payload)->assertSessionHasErrors('response.low');
        $this->put(route('admin.sla.update'), [])->assertSessionHasErrors();

        $this->assertSame(30, SlaPolicy::where('priority', 'critical')->value('response_minutes'));

        foreach ([$this->tech, $this->requester] as $user) {
            $this->actingAs($user)->get(route('admin.sla.edit'))->assertForbidden();
            $this->put(route('admin.sla.update'), $payload)->assertForbidden();
        }
    }

    // ---------- The state of a ticket ----------

    public function test_the_sla_state_of_a_ticket(): void
    {
        $onTrack = $this->slaTicket([], [
            'created_at' => now()->subMinutes(10),
            'response_due_at' => now()->addMinutes(20),
            'resolution_due_at' => now()->addMinutes(230),
        ]);
        $this->assertSame('on_track', $onTrack->slaState());

        $atRiskResponse = $this->slaTicket([], [
            'created_at' => now()->subMinutes(25),
            'response_due_at' => now()->addMinutes(5),
            'resolution_due_at' => now()->addMinutes(215),
        ]);
        $this->assertSame('at_risk', $atRiskResponse->slaState());

        $atRiskResolution = $this->slaTicket(['first_response_at' => now()->subMinutes(180)], [
            'created_at' => now()->subMinutes(190),
            'response_due_at' => now()->subMinutes(160),
            'resolution_due_at' => now()->addMinutes(50),
        ]);
        $this->assertSame('at_risk', $atRiskResolution->slaState());

        $breachedResolution = $this->slaTicket(['first_response_at' => now()->subMinutes(290)], [
            'created_at' => now()->subMinutes(300),
            'response_due_at' => now()->subMinutes(270),
            'resolution_due_at' => now()->subMinutes(60),
        ]);
        $this->assertSame('breached', $breachedResolution->slaState());

        $breachedResponse = $this->slaTicket([], [
            'created_at' => now()->subMinutes(40),
            'response_due_at' => now()->subMinutes(10),
            'resolution_due_at' => now()->addMinutes(200),
        ]);
        $this->assertSame('breached', $breachedResponse->slaState());

        // Answered in time, so a passed response deadline is not a breach.
        $answered = $this->slaTicket(['first_response_at' => now()->subMinutes(90)], [
            'created_at' => now()->subMinutes(100),
            'response_due_at' => now()->subMinutes(70),
            'resolution_due_at' => now()->addMinutes(140),
        ]);
        $this->assertSame('on_track', $answered->slaState());

        $met = $this->slaTicket(
            ['status' => TicketStatus::Resolved, 'resolved_at' => now()->subMinutes(10)],
            ['created_at' => now()->subMinutes(100), 'resolution_due_at' => now()->addMinutes(140)]
        );
        $this->assertSame('met', $met->slaState());

        $missed = $this->slaTicket(
            ['status' => TicketStatus::Closed, 'resolved_at' => now()->subMinutes(10)],
            ['created_at' => now()->subMinutes(300), 'resolution_due_at' => now()->subMinutes(60)]
        );
        $this->assertSame('missed', $missed->slaState());

        $cancelled = $this->slaTicket(
            ['status' => TicketStatus::Cancelled],
            ['resolution_due_at' => now()->subMinutes(60)]
        );
        $this->assertNull($cancelled->slaState());

        $noDates = $this->slaTicket();
        $this->assertNull($noDates->slaState());
    }

    // ---------- First response ----------

    public function test_the_first_staff_action_records_the_first_response(): void
    {
        $claimed = $this->makeTicket($this->requester);
        $this->actingAs($this->tech)->post(route('tickets.claim', $claimed));
        $this->assertNotNull($claimed->fresh()->first_response_at);

        $assigned = $this->makeTicket($this->requester);
        $this->actingAs($this->admin)->post(route('tickets.assign', $assigned), ['technician_id' => $this->tech->id]);
        $this->assertNull($assigned->fresh()->first_response_at, 'Only assigning is not a response.');

        $this->actingAs($this->tech)->post(route('tickets.start', $assigned));
        $this->assertNotNull($assigned->fresh()->first_response_at);
    }

    public function test_only_a_public_staff_comment_counts_as_a_response(): void
    {
        $ticket = $this->makeTicket($this->requester, [
            'status' => TicketStatus::Assigned,
            'assigned_to' => $this->tech->id,
        ]);

        $this->actingAs($this->requester)->post(route('tickets.comments.store', $ticket), ['body' => 'Please hurry']);
        $this->assertNull($ticket->fresh()->first_response_at);

        $this->actingAs($this->tech)->post(route('tickets.comments.store', $ticket), [
            'body' => 'Staff only note', 'is_internal' => 1,
        ]);
        $this->assertNull($ticket->fresh()->first_response_at);

        $this->actingAs($this->tech)->post(route('tickets.comments.store', $ticket), ['body' => 'We are looking into it.']);
        $this->assertNotNull($ticket->fresh()->first_response_at);
    }

    // ---------- Warnings and escalation ----------

    public function test_an_overdue_ticket_is_escalated_once(): void
    {
        $ticket = $this->overdueAssigned();

        $this->assertSame(['at_risk' => 0, 'breached' => 1], app(SlaService::class)->check());

        $ticket->refresh();
        $this->assertNotNull($ticket->sla_breached_at);
        $this->assertNotNull($ticket->escalated_at);

        $history = $ticket->histories()->first();
        $this->assertNull($history->changed_by);
        $this->assertSame($history->from_status, $history->to_status);
        $this->assertStringContainsString('SLA breached', $history->note);

        $this->assertSame(1, $this->admin->notifications()->count());
        $this->assertSame(1, $this->tech->notifications()->count());
        $this->assertSame(0, $this->requester->notifications()->count());

        // A second run does nothing new.
        $this->assertSame(['at_risk' => 0, 'breached' => 0], app(SlaService::class)->check());
        $this->assertSame(1, $this->admin->notifications()->count());
        $this->assertSame(1, $ticket->histories()->count());
    }

    public function test_the_scheduled_command_escalates_and_the_schedule_is_registered(): void
    {
        $ticket = $this->overdueAssigned();

        $this->artisan('tickets:check-sla')->assertSuccessful();

        $this->assertNotNull($ticket->fresh()->escalated_at);

        Artisan::call('schedule:list');
        $this->assertStringContainsString('tickets:check-sla', Artisan::output());
    }

    public function test_a_ticket_close_to_its_deadline_is_warned_once_and_escalated_later(): void
    {
        $ticket = $this->slaTicket(
            ['status' => TicketStatus::Assigned, 'assigned_to' => $this->tech->id, 'first_response_at' => now()->subMinutes(180)],
            [
                'created_at' => now()->subMinutes(190),
                'response_due_at' => now()->subMinutes(160),
                'resolution_due_at' => now()->addMinutes(50),
            ]
        );

        $this->assertSame(['at_risk' => 1, 'breached' => 0], app(SlaService::class)->check());

        $this->assertNotNull($ticket->fresh()->sla_warned_at);
        $this->assertNull($ticket->fresh()->sla_breached_at);
        $this->assertSame(1, $this->tech->notifications()->count());
        $this->assertSame(0, $this->admin->notifications()->count());
        $this->assertStringContainsString('SLA warning', $ticket->histories()->first()->note);

        // Warned only once.
        $this->assertSame(['at_risk' => 0, 'breached' => 0], app(SlaService::class)->check());
        $this->assertSame(1, $this->tech->notifications()->count());

        // An hour later the deadline has passed.
        $this->travel(60)->minutes();

        $this->assertSame(['at_risk' => 0, 'breached' => 1], app(SlaService::class)->check());
        $this->assertNotNull($ticket->fresh()->escalated_at);
        $this->assertSame(1, $this->admin->notifications()->count());
        $this->assertSame(2, $this->tech->notifications()->count());
    }

    public function test_an_unassigned_ticket_at_risk_warns_the_admins(): void
    {
        $this->slaTicket([], [
            'created_at' => now()->subMinutes(25),
            'response_due_at' => now()->addMinutes(5),
            'resolution_due_at' => now()->addMinutes(215),
        ]);

        $this->assertSame(['at_risk' => 1, 'breached' => 0], app(SlaService::class)->check());
        $this->assertSame(1, $this->admin->notifications()->count());
        $this->assertSame(0, $this->tech->notifications()->count());
    }

    public function test_finished_and_cancelled_tickets_are_never_escalated(): void
    {
        $dates = [
            'created_at' => now()->subHours(5),
            'response_due_at' => now()->subHours(4),
            'resolution_due_at' => now()->subHour(),
        ];

        $resolved = $this->slaTicket(['status' => TicketStatus::Resolved, 'resolved_at' => now()->subHour()], $dates);
        $cancelled = $this->slaTicket(['status' => TicketStatus::Cancelled], $dates);

        $this->assertSame(['at_risk' => 0, 'breached' => 0], app(SlaService::class)->check());
        $this->assertNull($resolved->fresh()->sla_breached_at);
        $this->assertNull($cancelled->fresh()->escalated_at);
    }

    public function test_inactive_admins_are_not_notified(): void
    {
        $inactive = $this->makeUser(Role::Admin, ['status' => 'inactive']);

        $this->overdueAssigned();
        app(SlaService::class)->check();

        $this->assertSame(0, $inactive->notifications()->count());
        $this->assertSame(1, $this->admin->notifications()->count());
    }

    public function test_requesters_do_not_see_internal_sla_notes_but_staff_do(): void
    {
        $ticket = $this->overdueAssigned();
        app(SlaService::class)->check();

        $this->actingAs($this->requester)->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertDontSee('SLA breached')
            ->assertDontSee('Resolve by');

        $this->actingAs($this->admin)->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('SLA breached')
            ->assertSee('Breached')
            ->assertSee('Escalated');
    }

    // ---------- Old tickets ----------

    public function test_backfill_gives_unfinished_tickets_their_due_dates_only(): void
    {
        $active = $this->makeTicket($this->requester, ['priority' => TicketPriority::Medium]);
        $closed = $this->makeTicket($this->requester, ['status' => TicketStatus::Closed]);

        $this->assertNull($active->resolution_due_at);

        $this->assertSame(1, app(SlaService::class)->backfill());

        $active->refresh();
        $this->assertSame($active->created_at->timestamp + 240 * 60, $active->response_due_at->timestamp);
        $this->assertSame($active->created_at->timestamp + 1440 * 60, $active->resolution_due_at->timestamp);
        $this->assertNull($closed->fresh()->resolution_due_at);
    }

    // ---------- Order of the queues (B5) ----------

    public function test_queues_show_critical_first_and_finished_tickets_last(): void
    {
        $this->makeTicket($this->requester, ['title' => 'Zulu low ticket', 'priority' => TicketPriority::Low]);
        $this->makeTicket($this->requester, ['title' => 'Mike high ticket', 'priority' => TicketPriority::High]);
        $this->makeTicket($this->requester, ['title' => 'Alpha critical ticket', 'priority' => TicketPriority::Critical]);
        $this->makeTicket($this->requester, [
            'title' => 'Yankee closed critical', 'priority' => TicketPriority::Critical, 'status' => TicketStatus::Closed,
        ]);

        $this->actingAs($this->admin)->get(route('tickets.index'))
            ->assertSeeInOrder([
                'Alpha critical ticket', 'Mike high ticket', 'Zulu low ticket', 'Yankee closed critical',
            ]);

        $this->actingAs($this->tech)->get(route('technician.dashboard'))
            ->assertSeeInOrder(['Alpha critical ticket', 'Mike high ticket', 'Zulu low ticket']);
    }

    public function test_an_escalated_ticket_goes_to_the_top_of_its_queue(): void
    {
        $this->makeTicket($this->requester, ['title' => 'Alpha critical fresh', 'priority' => TicketPriority::Critical]);
        $late = $this->makeTicket($this->requester, ['title' => 'Zulu low but late', 'priority' => TicketPriority::Low]);

        DB::table('tickets')->where('id', $late->id)->update(['escalated_at' => now()]);

        $this->actingAs($this->admin)->get(route('tickets.index'))
            ->assertSeeInOrder(['Zulu low but late', 'Alpha critical fresh']);
    }

    // ---------- Re-triage (B5) ----------

    public function test_an_admin_can_change_the_priority_and_the_clock_restarts_from_now(): void
    {
        $ticket = $this->slaTicket(['priority' => TicketPriority::Medium], [
            'created_at' => now()->subHour(),
            'sla_warned_at' => now()->subMinutes(5),
            'sla_breached_at' => now()->subMinutes(2),
        ]);

        $this->actingAs($this->admin)
            ->post(route('tickets.triage', $ticket), ['priority' => 'critical', 'category_id' => $ticket->category_id])
            ->assertSessionHas('success');

        $ticket->refresh();

        $this->assertSame(TicketPriority::Critical, $ticket->priority);
        $this->assertSame(now()->addMinutes(30)->timestamp, $ticket->response_due_at->timestamp);
        $this->assertSame(now()->addMinutes(240)->timestamp, $ticket->resolution_due_at->timestamp);
        $this->assertSame(now()->timestamp, $ticket->sla_started_at->timestamp);
        $this->assertNull($ticket->sla_warned_at);
        // A breach that was already recorded is never cleared.
        $this->assertNotNull($ticket->sla_breached_at);

        $history = $ticket->histories()->first();
        $this->assertEquals($this->admin->id, $history->changed_by);
        $this->assertStringContainsString('Re-triaged', $history->note);
        $this->assertStringContainsString('priority Medium', $history->note);
    }

    public function test_the_category_can_be_changed_and_an_unchanged_form_does_nothing(): void
    {
        $ticket = $this->makeTicket($this->requester);
        $other = Category::create(['name' => 'Software', 'status' => 'active']);

        $this->actingAs($this->admin);

        $this->post(route('tickets.triage', $ticket), ['priority' => 'medium', 'category_id' => $other->id])
            ->assertSessionHas('success');
        $this->assertEquals($other->id, $ticket->fresh()->category_id);

        $historyCount = $ticket->histories()->count();

        $this->post(route('tickets.triage', $ticket), ['priority' => 'medium', 'category_id' => $other->id])
            ->assertSessionHas('success', 'Nothing was changed.');
        $this->assertSame($historyCount, $ticket->histories()->count());
    }

    public function test_only_the_admin_or_the_assigned_technician_can_re_triage_an_unfinished_ticket(): void
    {
        $ticket = $this->makeTicket($this->requester, [
            'status' => TicketStatus::Assigned,
            'assigned_to' => $this->tech->id,
        ]);
        $form = ['priority' => 'high', 'category_id' => $ticket->category_id];

        $this->actingAs($this->requester)->post(route('tickets.triage', $ticket), $form)->assertForbidden();
        $this->actingAs($this->makeUser(Role::Technician))->post(route('tickets.triage', $ticket), $form)->assertForbidden();
        $this->assertSame(TicketPriority::Medium, $ticket->fresh()->priority);

        $this->actingAs($this->tech)->post(route('tickets.triage', $ticket), $form)->assertSessionHas('success');
        $this->assertSame(TicketPriority::High, $ticket->fresh()->priority);

        $closed = $this->makeTicket($this->requester, ['status' => TicketStatus::Closed]);
        $this->actingAs($this->admin)->post(route('tickets.triage', $closed), $form)->assertForbidden();
    }

    public function test_the_triage_form_is_validated(): void
    {
        $ticket = $this->makeTicket($this->requester);
        $inactive = Category::create(['name' => 'Old', 'status' => 'inactive']);

        $this->actingAs($this->admin);

        $this->post(route('tickets.triage', $ticket), ['priority' => 'urgent-now', 'category_id' => $ticket->category_id])
            ->assertSessionHasErrors('priority');
        $this->post(route('tickets.triage', $ticket), ['priority' => 'high', 'category_id' => $inactive->id])
            ->assertSessionHasErrors('category_id');
        $this->post(route('tickets.triage', $ticket), ['priority' => 'high', 'category_id' => 99999])
            ->assertSessionHasErrors('category_id');

        $this->assertSame(TicketPriority::Medium, $ticket->fresh()->priority);
    }

    public function test_a_ticket_in_a_now_inactive_category_can_still_change_priority(): void
    {
        $ticket = $this->makeTicket($this->requester);
        Category::whereKey($ticket->category_id)->update(['status' => 'inactive']);

        $this->actingAs($this->admin)
            ->post(route('tickets.triage', $ticket), ['priority' => 'high', 'category_id' => $ticket->category_id])
            ->assertSessionHas('success');

        $this->assertSame(TicketPriority::High, $ticket->fresh()->priority);
    }

    // ---------- Overdue filter, reports and dashboard ----------

    public function test_the_overdue_filter_shows_only_overdue_unfinished_tickets(): void
    {
        $late = $this->slaTicket(['title' => 'Alpha late ticket'], [
            'created_at' => now()->subHours(5),
            'response_due_at' => now()->subHours(4),
            'resolution_due_at' => now()->subHour(),
        ]);
        $this->slaTicket(['title' => 'Bravo fine ticket'], [
            'created_at' => now()->subMinutes(5),
            'response_due_at' => now()->addMinutes(55),
            'resolution_due_at' => now()->addHours(7),
        ]);
        $this->slaTicket(['title' => 'Charlie done ticket', 'status' => TicketStatus::Closed, 'resolved_at' => now()], [
            'created_at' => now()->subHours(5),
            'resolution_due_at' => now()->subHour(),
        ]);

        $this->actingAs($this->admin)->get(route('tickets.index', ['sla' => 'overdue']))
            ->assertSee('Alpha late ticket')
            ->assertDontSee('Bravo fine ticket')
            ->assertDontSee('Charlie done ticket');

        $this->assertNotNull($late);
    }

    public function test_sla_compliance_is_counted_in_the_reports(): void
    {
        $this->slaTicket(
            ['status' => TicketStatus::Closed, 'resolved_at' => now()->subHour()],
            ['created_at' => now()->subHours(3), 'resolution_due_at' => now()]
        );
        $this->slaTicket(
            ['status' => TicketStatus::Closed, 'resolved_at' => now()],
            ['created_at' => now()->subHours(8), 'resolution_due_at' => now()->subHours(2)]
        );
        $this->slaTicket([], [
            'created_at' => now()->subHours(5),
            'response_due_at' => now()->subHours(4),
            'resolution_due_at' => now()->subHour(),
            'escalated_at' => now(),
        ]);

        $summary = app(ReportService::class)->slaSummary();

        $this->assertSame(2, $summary['finished']);
        $this->assertSame(1, $summary['met']);
        $this->assertSame(50.0, (float) $summary['compliance']);
        $this->assertSame(1, $summary['overdue']);
        $this->assertSame(1, $summary['escalated']);

        $this->actingAs($this->admin)->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('SLA compliance')
            ->assertSee('50%')
            ->assertSee('Overdue now');
    }

    public function test_the_compliance_is_empty_when_nothing_has_finished(): void
    {
        $summary = app(ReportService::class)->slaSummary();

        $this->assertNull($summary['compliance']);
        $this->assertSame(0, $summary['overdue']);
    }

    public function test_the_admin_dashboard_shows_the_overdue_card(): void
    {
        $this->overdueAssigned();

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('SLA overdue')
            ->assertSee('sla=overdue', false);
    }

    public function test_the_sla_column_is_for_staff_only(): void
    {
        $this->overdueAssigned();

        $this->actingAs($this->admin)->get(route('tickets.index'))->assertSee('Breached');
        $this->actingAs($this->requester)->get(route('tickets.index'))->assertDontSee('Breached');
    }
}
