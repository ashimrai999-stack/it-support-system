<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketStatusFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $tech;

    private User $requester;

    // Title that belongs to each status.
    private array $titles = [
        'open' => 'Alpha open ticket',
        'assigned' => 'Bravo assigned ticket',
        'in_progress' => 'Charlie progress ticket',
                'waiting' => 'Golf waiting ticket',
        'resolved' => 'Delta resolved ticket',
        'closed' => 'Echo closed ticket',
        'cancelled' => 'Foxtrot cancelled ticket',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->makeUser(Role::Admin);
        $this->tech = $this->makeUser(Role::Technician);
        $this->requester = $this->makeUser(Role::Requester);

        foreach (TicketStatus::cases() as $status) {
            $this->makeTicket($this->requester, [
                'title' => $this->titles[$status->value],
                'status' => $status,
                'assigned_to' => $status === TicketStatus::Open || $status === TicketStatus::Cancelled
                    ? null
                    : $this->tech->id,
            ]);
        }
    }

    public function test_choosing_a_status_shows_only_that_status(): void
    {
        $this->actingAs($this->admin);

        foreach ($this->titles as $status => $title) {
            $response = $this->get(route('tickets.index', ['status' => $status]))->assertOk();

            foreach ($this->titles as $otherStatus => $otherTitle) {
                $otherStatus === $status
                    ? $response->assertSee($otherTitle)
                    : $response->assertDontSee($otherTitle);
            }
        }
    }

    public function test_all_status_shows_everything(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('tickets.index', ['status' => '']))
            ->assertOk();

        foreach ($this->titles as $title) {
            $response->assertSee($title);
        }
    }

    public function test_the_chosen_status_stays_selected_and_the_notice_shows(): void
    {
        $this->actingAs($this->admin)->get(route('tickets.index', ['status' => 'closed']))
            ->assertSee('value="closed" selected', false)
            ->assertSee('Showing')
            ->assertSee('tickets only');
    }

    public function test_the_dropdowns_reload_the_list_when_changed(): void
    {
        $this->actingAs($this->admin)->get(route('tickets.index'))
            ->assertSee('name="status" class="form-select" onchange="this.form.submit()"', false)
            ->assertSee('name="priority" class="form-select" onchange="this.form.submit()"', false);
    }

    public function test_status_works_together_with_the_other_filters(): void
    {
        $this->makeTicket($this->requester, [
            'title' => 'Open and critical',
            'priority' => TicketPriority::Critical,
        ]);

        $this->actingAs($this->admin)
            ->get(route('tickets.index', ['status' => 'open', 'priority' => 'critical']))
            ->assertSee('Open and critical')
            ->assertDontSee('Alpha open ticket')
            ->assertDontSee('Echo closed ticket');
    }

    public function test_an_unknown_status_is_ignored_and_never_crashes(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('tickets.index', ['status' => 'hacker']))
            ->assertOk();

        foreach ($this->titles as $title) {
            $response->assertSee($title);
        }

        $this->get('/tickets?status[]=open')->assertOk();
    }

    public function test_a_requester_only_filters_their_own_tickets(): void
    {
        $other = $this->makeUser(Role::Requester);
        $this->makeTicket($other, ['title' => 'Someone elses open ticket']);

        $this->actingAs($this->requester)->get(route('tickets.index', ['status' => 'open']))
            ->assertSee('Alpha open ticket')
            ->assertDontSee('Someone elses open ticket')
            ->assertDontSee('Echo closed ticket');
    }

    public function test_an_empty_result_names_the_status(): void
    {
        $other = $this->makeUser(Role::Requester);

        $this->actingAs($other)->get(route('tickets.index', ['status' => 'closed']))
            ->assertSee('No Closed tickets found.');
    }

    public function test_the_status_stays_when_you_go_to_the_next_page(): void
    {
        foreach (range(1, 12) as $i) {
            $this->makeTicket($this->requester, ['title' => "Bulk open {$i}"]);
        }

        $this->actingAs($this->admin)->get(route('tickets.index', ['status' => 'open']))
            ->assertSee('status=open', false);
    }
}
