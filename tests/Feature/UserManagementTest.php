<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Hari Tech',
            'email' => 'hari@test.com',
            'phone' => '9800000000',
            'role' => 'technician',
            'branch_id' => $this->branch()->id,
            'status' => 'active',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], $overrides);
    }

    public function test_admin_can_create_a_technician(): void
    {
        $admin = $this->makeUser(Role::Admin);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), $this->validData())
            ->assertRedirect(route('admin.users.index'));

        $user = User::where('email', 'hari@test.com')->firstOrFail();

        $this->assertSame(Role::Technician, $user->role);
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_user_form_rejects_bad_input(): void
    {
        $admin = $this->makeUser(Role::Admin);
        $this->makeUser(Role::Requester, ['email' => 'taken@test.com']);

        $this->actingAs($admin);

        $this->post(route('admin.users.store'), $this->validData(['email' => 'taken@test.com']))
            ->assertSessionHasErrors('email');

        $this->post(route('admin.users.store'), $this->validData(['role' => 'superadmin']))
            ->assertSessionHasErrors('role');

        $this->post(route('admin.users.store'), $this->validData(['password' => 'short', 'password_confirmation' => 'short']))
            ->assertSessionHasErrors('password');

        $this->post(route('admin.users.store'), $this->validData(['password_confirmation' => 'different123']))
            ->assertSessionHasErrors('password');
    }

    public function test_editing_without_a_password_keeps_the_old_one(): void
    {
        $admin = $this->makeUser(Role::Admin);
        $user = $this->makeUser(Role::Requester, ['email' => 'keep@test.com']);

        $this->actingAs($admin)->put(route('admin.users.update', $user), $this->validData([
            'email' => 'keep@test.com',
            'role' => 'requester',
            'password' => '',
            'password_confirmation' => '',
        ]))->assertRedirect(route('admin.users.index'));

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_admin_can_deactivate_and_activate_a_user(): void
    {
        $admin = $this->makeUser(Role::Admin);
        $user = $this->makeUser(Role::Technician);

        $this->actingAs($admin)->patch(route('admin.users.toggle-status', $user));
        $this->assertSame('inactive', $user->fresh()->status);

        $this->patch(route('admin.users.toggle-status', $user));
        $this->assertSame('active', $user->fresh()->status);
    }

    public function test_admin_cannot_deactivate_or_demote_themselves(): void
    {
        $admin = $this->makeUser(Role::Admin);

        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-status', $admin))
            ->assertSessionHas('error');

        // Even if someone sends a tampered form, the server keeps the admin role.
        $this->put(route('admin.users.update', $admin), $this->validData([
            'email' => $admin->email,
            'role' => 'requester',
            'status' => 'inactive',
            'password' => '',
            'password_confirmation' => '',
        ]));

        $admin->refresh();
        $this->assertSame(Role::Admin, $admin->role);
        $this->assertSame('active', $admin->status);
    }
}
