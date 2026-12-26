<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Http\Controllers\GuestTicketController;
use App\Models\Category;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class GuestTicketLimitTest extends TestCase
{
    use RefreshDatabase;

    private function form(array $overrides = []): array
    {
        $category = Category::firstOrCreate(['name' => 'Network'], ['status' => 'active']);

        return array_merge([
            'guest_name' => 'Visitor One',
            'guest_email' => 'visitor@test.com',
            'contact_phone' => '9800000000',
            'branch_id' => $this->branch()->id,
            'category_id' => $category->id,
            'priority' => 'medium',
            'title' => 'Printer is jammed',
            'description' => 'The printer on the first floor is jammed again.',
            'website' => '',
        ], $overrides);
    }

    private function send(int $times): void
    {
        for ($i = 1; $i <= $times; $i++) {
            $this->post(route('guest.tickets.store'), $this->form(['title' => "Request {$i}"]))
                ->assertRedirect(route('login'))
                ->assertSessionHas('guest_ticket');
        }
    }

    public function test_ten_tickets_are_allowed_and_the_address_is_saved(): void
    {
        Mail::fake();

        $this->send(GuestTicketController::DAILY_LIMIT);

        $this->assertSame(10, Ticket::count());
        $this->assertSame('127.0.0.1', Ticket::firstOrFail()->guest_ip);
    }

    public function test_the_eleventh_ticket_is_refused_with_a_friendly_message(): void
    {
        Mail::fake();
        $this->send(10);

        $this->followingRedirects()
            ->post(route('guest.tickets.store'), $this->form(['title' => 'Request 11']))
            ->assertOk()
            ->assertSee('You have reached the daily limit of 10 requests');

        $this->assertSame(10, Ticket::count());
    }

    public function test_form_mistakes_do_not_use_up_the_limit(): void
    {
        Mail::fake();

        for ($i = 0; $i < 15; $i++) {
            $this->post(route('guest.tickets.store'), $this->form(['contact_phone' => 'abc']))
                ->assertSessionHasErrors('contact_phone', null, 'guestTicket');
        }

        $this->assertSame(0, Ticket::count());

        $this->post(route('guest.tickets.store'), $this->form())->assertSessionHas('guest_ticket');
        $this->assertSame(1, Ticket::count());
    }

    public function test_the_limit_is_per_device_so_another_address_is_not_blocked(): void
    {
        Mail::fake();
        $this->send(10);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])
            ->post(route('guest.tickets.store'), $this->form(['title' => 'From another computer']))
            ->assertSessionHas('guest_ticket');

        $this->assertSame(11, Ticket::count());
        $this->assertSame('10.0.0.9', Ticket::latest('id')->firstOrFail()->guest_ip);
    }

    public function test_the_window_is_a_rolling_24_hours(): void
    {
        Mail::fake();
        $this->send(10);

        // 23 hours ago: still inside the window, so still blocked.
        DB::table('tickets')->where('is_guest', true)->update(['created_at' => now()->subHours(23)]);
        $this->post(route('guest.tickets.store'), $this->form())->assertSessionHas('guest_limit');
        $this->assertSame(10, Ticket::count());

        // 25 hours ago: outside the window, so allowed again.
        DB::table('tickets')->where('is_guest', true)->update(['created_at' => now()->subHours(25)]);
        $this->post(route('guest.tickets.store'), $this->form())->assertSessionHas('guest_ticket');
        $this->assertSame(11, Ticket::count());
    }

    public function test_employee_tickets_do_not_count_towards_the_guest_limit(): void
    {
        Mail::fake();
        $employee = $this->makeUser(Role::Requester);

        for ($i = 0; $i < 12; $i++) {
            $this->makeTicket($employee, ['title' => "Employee ticket {$i}"]);
        }

        $this->post(route('guest.tickets.store'), $this->form())->assertSessionHas('guest_ticket');
    }

    public function test_the_pop_up_matches_the_employee_form(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Your name')
            ->assertSee('Your email')
            ->assertSee('name="title"', false)
            ->assertSee('Select branch')
            ->assertSee('Where is the problem?')
            ->assertSee('The technician will call you on this number.')
            ->assertSee('Submit Ticket')
            ->assertSee('Cancel')
            ->assertSee('Describe the problem. What happened? Any error message?');
    }
}
