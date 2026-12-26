<?php

namespace Tests\Feature;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_login_page(): void
    {
        foreach (['/', '/home', '/tickets', '/notifications', '/admin/dashboard'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_a_user_can_log_in(): void
    {
        $user = $this->makeUser(Role::Admin, ['email' => 'admin@test.com']);

        $this->post('/login', ['email' => 'admin@test.com', 'password' => 'password'])
            ->assertRedirect('/home');

        $this->assertAuthenticatedAs($user);
    }

    public function test_each_role_is_sent_to_its_own_dashboard(): void
    {
        $cases = [
            [Role::Admin, 'admin.dashboard'],
            [Role::Technician, 'technician.dashboard'],
            [Role::Requester, 'requester.dashboard'],
        ];

        foreach ($cases as [$role, $dashboard]) {
            $this->actingAs($this->makeUser($role))
                ->get('/home')
                ->assertRedirect(route($dashboard));
        }
    }

    public function test_an_inactive_user_cannot_log_in(): void
    {
        $this->makeUser(Role::Requester, ['email' => 'off@test.com', 'status' => 'inactive']);

        $this->post('/login', ['email' => 'off@test.com', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_a_user_deactivated_while_logged_in_is_logged_out(): void
    {
        $user = $this->makeUser(Role::Requester, ['status' => 'inactive']);

        $this->actingAs($user)
            ->get('/home')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_wrong_passwords(): void
    {
        $this->makeUser(Role::Requester, ['email' => 'limit@test.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'limit@test.com', 'password' => 'wrong-password']);
        }

        // Even the correct password is refused now.
        $this->post('/login', ['email' => 'limit@test.com', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertStringContainsString('Too many', session('errors')->first('email'));
    }

    public function test_public_registration_and_password_reset_are_disabled(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Hacker',
            'email' => 'hacker@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertNotFound();
        $this->get('/password/reset')->assertNotFound();
    }

    public function test_roles_cannot_open_pages_that_belong_to_other_roles(): void
    {
        $admin = $this->makeUser(Role::Admin);
        $tech = $this->makeUser(Role::Technician);
        $requester = $this->makeUser(Role::Requester);

        $adminPages = [
            '/admin/dashboard', '/admin/users', '/admin/branches',
            '/admin/categories', '/admin/reports', '/admin/audit-logs',
        ];

        foreach ($adminPages as $url) {
            $this->actingAs($tech)->get($url)->assertForbidden();
            $this->actingAs($requester)->get($url)->assertForbidden();
            $this->actingAs($admin)->get($url)->assertOk();
        }

        $this->actingAs($admin)->get('/technician/dashboard')->assertForbidden();
        $this->actingAs($requester)->get('/technician/dashboard')->assertForbidden();
        $this->actingAs($tech)->get('/requester/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/tickets/create')->assertForbidden();
        $this->actingAs($tech)->get('/tickets/create')->assertForbidden();
    }

    public function test_each_dashboard_loads_for_its_role(): void
    {
        $this->actingAs($this->makeUser(Role::Admin))->get('/admin/dashboard')->assertOk();
        $this->actingAs($this->makeUser(Role::Technician))->get('/technician/dashboard')->assertOk();
        $this->actingAs($this->makeUser(Role::Requester))->get('/requester/dashboard')->assertOk();
    }
}
