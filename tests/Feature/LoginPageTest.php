<?php

namespace Tests\Feature;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_login_page_shows_and_has_no_register_or_reset_links(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Welcome back')
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertDontSee('Register')
            ->assertDontSee('Forgot');
    }

    public function test_a_wrong_password_shows_a_friendly_error(): void
    {
        $this->makeUser(Role::Requester, ['email' => 'ui@test.com']);

        $this->from('/login')
            ->followingRedirects()
            ->post('/login', ['email' => 'ui@test.com', 'password' => 'wrong-password'])
            ->assertSee('These credentials do not match our records');
    }

    public function test_a_logged_in_user_is_sent_away_from_the_login_page(): void
    {
        $this->actingAs($this->makeUser(Role::Requester))
            ->get('/login')
            ->assertRedirect();
    }
}
