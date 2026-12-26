<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use RefreshDatabase;

    private function form(Category $category, array $overrides = []): array
    {
        return array_merge([
            'title' => 'WiFi is down',
            'description' => 'There is no WiFi on the whole second floor.',
            'category_id' => $category->id,
            'priority' => 'high',
            'branch_id' => $this->branch()->id,
            'contact_phone' => '9800000000',
        ], $overrides);
    }

    public function test_a_requester_can_create_a_ticket_and_gets_a_number(): void
    {
        $requester = $this->makeUser(Role::Requester);
        $category = Category::create(['name' => 'Network', 'status' => 'active']);

        $this->actingAs($requester)
            ->post(route('tickets.store'), $this->form($category))
            ->assertRedirect();

        $ticket = Ticket::firstOrFail();

        $this->assertMatchesRegularExpression('/^IT-\d{4}-\d{5}$/', $ticket->ticket_number);
        $this->assertSame(TicketStatus::Open, $ticket->status);
        $this->assertSame(TicketPriority::High, $ticket->priority);
        $this->assertEquals($requester->id, $ticket->requester_id);
        $this->assertEquals($this->branch()->id, $ticket->branch_id);
        $this->assertSame('9800000000', $ticket->contact_phone);
        $this->assertDatabaseHas('ticket_status_histories', [
            'ticket_id' => $ticket->id,
            'to_status' => 'open',
        ]);
    }

    public function test_the_ticket_form_is_validated(): void
    {
        $requester = $this->makeUser(Role::Requester);
        $inactive = Category::create(['name' => 'Old', 'status' => 'inactive']);
        $active = Category::create(['name' => 'Ok', 'status' => 'active']);

        $this->actingAs($requester)->post(route('tickets.store'), [])
            ->assertSessionHasErrors(['title', 'description', 'branch_id', 'contact_phone', 'category_id', 'priority']);

        $this->post(route('tickets.store'), $this->form($inactive))
            ->assertSessionHasErrors('category_id');

        $this->post(route('tickets.store'), $this->form($active, ['priority' => 'urgent-now']))
            ->assertSessionHasErrors('priority');

        $this->assertSame(0, Ticket::count());
    }

    public function test_only_requesters_can_create_tickets(): void
    {
        $category = Category::create(['name' => 'Network', 'status' => 'active']);
        $data = $this->form($category, ['title' => 'Test', 'priority' => 'low']);

        $this->actingAs($this->makeUser(Role::Admin))->post(route('tickets.store'), $data)->assertForbidden();
        $this->actingAs($this->makeUser(Role::Technician))->post(route('tickets.store'), $data)->assertForbidden();
        $this->assertSame(0, Ticket::count());
    }

    public function test_a_requester_sees_only_their_own_tickets(): void
    {
        $mine = $this->makeTicket($first = $this->makeUser(Role::Requester));
        $theirs = $this->makeTicket($this->makeUser(Role::Requester));

        $this->actingAs($first)->get(route('tickets.index'))
            ->assertOk()
            ->assertSee($mine->ticket_number)
            ->assertDontSee($theirs->ticket_number);
    }

    public function test_staff_see_every_ticket(): void
    {
        $a = $this->makeTicket($this->makeUser(Role::Requester));
        $b = $this->makeTicket($this->makeUser(Role::Requester));

        foreach ([Role::Admin, Role::Technician] as $role) {
            $this->actingAs($this->makeUser($role))->get(route('tickets.index'))
                ->assertSee($a->ticket_number)
                ->assertSee($b->ticket_number);
        }
    }

    public function test_a_requester_cannot_open_someone_elses_ticket(): void
    {
        $owner = $this->makeUser(Role::Requester);
        $ticket = $this->makeTicket($owner);

        $this->actingAs($owner)->get(route('tickets.show', $ticket))->assertOk();
        $this->actingAs($this->makeUser(Role::Requester))->get(route('tickets.show', $ticket))->assertForbidden();
        $this->actingAs($this->makeUser(Role::Admin))->get(route('tickets.show', $ticket))->assertOk();
        $this->actingAs($this->makeUser(Role::Technician))->get(route('tickets.show', $ticket))->assertOk();
    }

    public function test_search_and_filters_narrow_the_list(): void
    {
        $admin = $this->makeUser(Role::Admin);
        $requester = $this->makeUser(Role::Requester);

        $vpn = $this->makeTicket($requester, ['title' => 'VPN is broken', 'priority' => TicketPriority::Critical]);
        $printer = $this->makeTicket($requester, ['title' => 'Printer jam', 'priority' => TicketPriority::Low]);

        $this->actingAs($admin);

        $this->get(route('tickets.index', ['search' => 'VPN']))
            ->assertSee($vpn->ticket_number)
            ->assertDontSee($printer->ticket_number);

        $this->get(route('tickets.index', ['priority' => 'low']))
            ->assertSee($printer->ticket_number)
            ->assertDontSee($vpn->ticket_number);

        $this->get(route('tickets.index', ['search' => $vpn->ticket_number]))
            ->assertSee($vpn->ticket_number)
            ->assertDontSee($printer->ticket_number);
    }

    public function test_ticket_text_is_escaped_to_stop_script_injection(): void
    {
        $requester = $this->makeUser(Role::Requester);
        $ticket = $this->makeTicket($requester, ['description' => '<script>alert("xss")</script>']);

        $this->actingAs($requester)->get(route('tickets.show', $ticket))
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }
}
