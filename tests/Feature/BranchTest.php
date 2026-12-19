<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchTest extends TestCase
{
    use RefreshDatabase;

    private function ticketForm(array $overrides = []): array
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

    public function test_the_admin_form_saves_the_users_branch(): void
    {
        $admin = $this->makeUser(Role::Admin);
        $dharan = Branch::create(['name' => 'Dharan Branch', 'code' => 'DHR', 'status' => 'active']);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Hari Tech',
            'email' => 'hari@test.com',
            'phone' => '9800000000',
            'role' => 'technician',
            'branch_id' => $dharan->id,
            'status' => 'active',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertEquals($dharan->id, User::where('email', 'hari@test.com')->value('branch_id'));
    }

    public function test_the_ticket_form_preselects_the_employees_branch(): void
    {
        $dharan = Branch::create(['name' => 'Dharan Branch', 'code' => 'DHR', 'status' => 'active']);
        $employee = $this->makeUser(Role::Requester, ['branch_id' => $dharan->id]);

        $this->actingAs($employee)->get(route('tickets.create'))
            ->assertOk()
            ->assertSee('Dharan Branch (DHR)')
            ->assertSee('value="' . $dharan->id . '" selected', false);
    }

    public function test_the_ticket_saves_the_chosen_branch(): void
    {
        $dharan = Branch::create(['name' => 'Dharan Branch', 'code' => 'DHR', 'status' => 'active']);
        $employee = $this->makeUser(Role::Requester);

        $this->actingAs($employee)
            ->post(route('tickets.store'), $this->ticketForm(['branch_id' => $dharan->id]))
            ->assertRedirect();

        $this->assertEquals($dharan->id, Ticket::firstOrFail()->branch_id);
    }

    public function test_a_branch_is_required_and_must_be_active(): void
    {
        $closed = Branch::create(['name' => 'Old Branch', 'code' => 'OLD', 'status' => 'inactive']);
        $employee = $this->makeUser(Role::Requester);

        $this->actingAs($employee)
            ->post(route('tickets.store'), $this->ticketForm(['branch_id' => '']))
            ->assertSessionHasErrors('branch_id');

        $this->post(route('tickets.store'), $this->ticketForm(['branch_id' => $closed->id]))
            ->assertSessionHasErrors('branch_id');

        $this->post(route('tickets.store'), $this->ticketForm(['branch_id' => 99999]))
            ->assertSessionHasErrors('branch_id');

        $this->assertSame(0, Ticket::count());
    }

    public function test_both_branches_show_on_the_ticket_page(): void
    {
        $dharan = Branch::create(['name' => 'Dharan Branch', 'code' => 'DHR', 'status' => 'active']);
        $employee = $this->makeUser(Role::Requester, ['branch_id' => $this->branch()->id]);
        $tech = $this->makeUser(Role::Technician, ['branch_id' => $dharan->id]);
        $ticket = $this->makeTicket($employee, ['assigned_to' => $tech->id]);

        $this->actingAs($employee)->get(route('tickets.show', $ticket))
            ->assertSee('Head Office')
            ->assertSee('Dharan Branch');
    }
}