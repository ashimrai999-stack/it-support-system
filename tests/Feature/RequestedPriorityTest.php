<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TicketPriority;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RequestedPriorityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $requester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->makeUser(Role::Admin);
        $this->requester = $this->makeUser(Role::Requester);

        $this->freezeTime();
    }

    private function form(string $priority): array
    {
        $category = Category::firstOrCreate(['name' => 'Network'], ['status' => 'active']);

        return [
            'title' => 'Server room is down',
            'description' => 'Nobody can reach the main server.',
            'category_id' => $category->id,
            'priority' => $priority,
            'branch_id' => $this->branch()->id,
            'contact_phone' => '9800000000',
        ];
    }

    private function raise(string $priority): Ticket
    {
        $this->actingAs($this->requester)->post(route('tickets.store'), $this->form($priority))->assertRedirect();

        return Ticket::latest('id')->firstOrFail();
    }

    public function test_a_critical_request_is_handled_as_high_until_staff_confirm_it(): void
    {
        Mail::fake();

        $ticket = $this->raise('critical');

        $this->assertSame(TicketPriority::High, $ticket->priority);
        $this->assertSame(TicketPriority::Critical, $ticket->requested_priority);
        $this->assertNull($ticket->triaged_at);
        $this->assertTrue($ticket->needsTriage());

        // The High targets (60 / 480 minutes), not the Critical ones (30 / 240).
        $this->assertSame(now()->addMinutes(60)->timestamp, $ticket->response_due_at->timestamp);
        $this->assertSame(now()->addMinutes(480)->timestamp, $ticket->resolution_due_at->timestamp);
    }

    public function test_other_priorities_are_kept_as_asked_but_still_wait_for_confirmation(): void
    {
        Mail::fake();

        foreach (['low', 'medium', 'high'] as $priority) {
            $ticket = $this->raise($priority);

            $this->assertSame($priority, $ticket->priority->value);
            $this->assertSame($priority, $ticket->requested_priority->value);
            $this->assertNull($ticket->triaged_at);
        }
    }

    public function test_a_guest_cannot_get_a_critical_sla_either(): void
    {
        Mail::fake();

        $this->post(route('guest.tickets.store'), $this->form('critical') + [
            'guest_name' => 'Visitor One',
            'guest_email' => 'visitor@test.com',
            'website' => '',
        ])->assertSessionHas('guest_ticket');

        $ticket = Ticket::firstOrFail();

        $this->assertSame(TicketPriority::High, $ticket->priority);
        $this->assertSame(TicketPriority::Critical, $ticket->requested_priority);
        $this->assertSame(now()->addMinutes(480)->timestamp, $ticket->resolution_due_at->timestamp);
    }

    public function test_staff_can_raise_the_priority_and_it_becomes_confirmed(): void
    {
        Mail::fake();
        $ticket = $this->raise('critical');

        $this->actingAs($this->admin)
            ->post(route('tickets.triage', $ticket), ['priority' => 'critical', 'category_id' => $ticket->category_id])
            ->assertSessionHas('success');

        $ticket->refresh();

        $this->assertSame(TicketPriority::Critical, $ticket->priority);
        $this->assertNotNull($ticket->triaged_at);
        $this->assertFalse($ticket->needsTriage());
        $this->assertSame(now()->addMinutes(30)->timestamp, $ticket->response_due_at->timestamp);
        $this->assertSame(now()->addMinutes(240)->timestamp, $ticket->resolution_due_at->timestamp);
        $this->assertStringContainsString('priority High → Critical', $ticket->histories()->first()->note);
    }

    public function test_staff_can_confirm_the_priority_without_changing_it(): void
    {
        Mail::fake();
        $ticket = $this->raise('critical');
        $form = ['priority' => 'high', 'category_id' => $ticket->category_id];

        $this->actingAs($this->admin)->post(route('tickets.triage', $ticket), $form)
            ->assertSessionHas('success', 'Ticket updated.');

        $ticket->refresh();
        $this->assertSame(TicketPriority::High, $ticket->priority);
        $this->assertNotNull($ticket->triaged_at);
        $this->assertStringContainsString('priority confirmed as High', $ticket->histories()->first()->note);

        // Saving the same thing again changes nothing.
        $this->post(route('tickets.triage', $ticket), $form)->assertSessionHas('success', 'Nothing was changed.');
    }

    public function test_the_admins_are_told_when_the_request_was_capped(): void
    {
        Mail::fake();
        $this->raise('critical');

        $this->assertStringContainsString(
            'requested Critical, please triage',
            $this->admin->notifications()->firstOrFail()->data['message']
        );
    }

    public function test_the_needs_triage_marker_is_for_staff_only(): void
    {
        Mail::fake();
        $ticket = $this->raise('critical');

        $this->actingAs($this->admin)->get(route('tickets.index'))->assertSee('needs triage');
        $this->get(route('tickets.show', $ticket))->assertSee('Needs triage')->assertSee('Requested priority');

        $this->actingAs($this->requester)->get(route('tickets.index'))->assertDontSee('needs triage');
        $this->get(route('tickets.show', $ticket))->assertDontSee('Needs triage');
    }

    public function test_the_forms_ask_how_urgent_it_is(): void
    {
        $this->actingAs($this->requester)->get(route('tickets.create'))
            ->assertOk()
            ->assertSee('How urgent is it?')
            ->assertSee('A Critical request is handled as High until then.');

        auth()->logout();

        $this->get('/login')->assertSee('How urgent is it?');
    }

    public function test_existing_tickets_do_not_need_triage(): void
    {
        $ticket = $this->makeTicket($this->requester, ['priority' => TicketPriority::Critical]);

        $this->assertNull($ticket->requested_priority);
        $this->assertFalse($ticket->needsTriage());
    }
}
