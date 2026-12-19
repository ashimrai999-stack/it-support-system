<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Mail\TicketAssignedMail;
use App\Models\Category;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactPhoneTest extends TestCase
{
    use RefreshDatabase;

    private function form(array $overrides = []): array
    {
        $category = Category::firstOrCreate(['name' => 'Network'], ['status' => 'active']);

        return array_merge([
            'title' => 'WiFi is down',
            'description' => 'There is no WiFi on the second floor.',
            'category_id' => $category->id,
            'priority' => 'high',
            'branch_id' => $this->branch()->id,
            'contact_phone' => '9800000000',
        ], $overrides);
    }

    public function test_the_phone_is_saved_with_the_ticket(): void
    {
        $employee = $this->makeUser(Role::Requester);

        $this->actingAs($employee)
            ->post(route('tickets.store'), $this->form(['contact_phone' => '+977 9812345678']))
            ->assertRedirect();

        $this->assertSame('+977 9812345678', Ticket::firstOrFail()->contact_phone);
    }

    public function test_the_phone_is_required_and_must_look_like_a_number(): void
    {
        $employee = $this->makeUser(Role::Requester);

        $this->actingAs($employee);

        foreach (['', 'abc', '12', '98-<script>', '9800000000000000000000'] as $bad) {
            $this->post(route('tickets.store'), $this->form(['contact_phone' => $bad]))
                ->assertSessionHasErrors('contact_phone');
        }

        $this->assertSame(0, Ticket::count());
    }

    public function test_the_form_is_prefilled_from_the_profile_phone(): void
    {
        $employee = $this->makeUser(Role::Requester, ['phone' => '9811111111']);

        $this->actingAs($employee)->get(route('tickets.create'))
            ->assertOk()
            ->assertSee('value="9811111111"', false);
    }

    public function test_staff_see_a_tap_to_call_link(): void
    {
        $employee = $this->makeUser(Role::Requester);
        $ticket = $this->makeTicket($employee, ['contact_phone' => '+977 981-234 5678']);

        foreach ([Role::Technician, Role::Admin] as $role) {
            $this->actingAs($this->makeUser($role))->get(route('tickets.show', $ticket))
                ->assertSee('href="tel:+9779812345678"', false);
        }

        $this->actingAs($this->makeUser(Role::Technician))->get(route('tickets.index'))
            ->assertSee('href="tel:+9779812345678"', false);
    }

    public function test_the_assignment_email_contains_the_phone(): void
    {
        Mail::fake();
        $admin = $this->makeUser(Role::Admin);
        $tech = $this->makeUser(Role::Technician);
        $ticket = $this->makeTicket($this->makeUser(Role::Requester), ['contact_phone' => '9800000000']);

        $this->actingAs($admin)
            ->post(route('tickets.assign', $ticket), ['technician_id' => $tech->id]);

        Mail::assertSent(TicketAssignedMail::class, function ($mail) use ($tech) {
            $mail->assertSeeInHtml('tel:9800000000', false);

            return $mail->hasTo($tech->email);
        });
    }
}