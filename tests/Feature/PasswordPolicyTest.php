<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Mail\AccountChangedMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordPolicyTest extends TestCase
{
    use RefreshDatabase;

    private function userForm(array $overrides = []): array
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

    public function test_a_new_user_must_change_the_password_and_gets_it_by_email(): void
    {
        Mail::fake();
        $admin = $this->makeUser(Role::Admin);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), $this->userForm())
            ->assertRedirect(route('admin.users.index'));

        $user = User::where('email', 'hari@test.com')->firstOrFail();
        $this->assertTrue((bool) $user->must_change_password);

        Mail::assertSent(AccountChangedMail::class, 1);
        Mail::assertSent(AccountChangedMail::class, function ($mail) {
            $mail->assertSeeInHtml('hari@test.com');
            $mail->assertSeeInHtml('password123');

            return $mail->hasTo('hari@test.com');
        });
    }

    public function test_an_admin_reset_forces_a_change_and_emails_the_temporary_password(): void
    {
        Mail::fake();
        $admin = $this->makeUser(Role::Admin);
        $user = $this->makeUser(Role::Requester);

        $this->actingAs($admin)->put(route('admin.users.update', $user), $this->userForm([
            'email' => $user->email,
            'role' => 'requester',
            'password' => 'TempSecret99',
            'password_confirmation' => 'TempSecret99',
        ]));

        $this->assertTrue((bool) $user->fresh()->must_change_password);
        $this->assertTrue(Hash::check('TempSecret99', $user->fresh()->password));

        Mail::assertSent(AccountChangedMail::class, function ($mail) use ($user) {
            $mail->assertSeeInHtml('TempSecret99');

            return $mail->hasTo($user->email);
        });
    }

    public function test_editing_without_a_password_changes_nothing_and_sends_nothing(): void
    {
        Mail::fake();
        $admin = $this->makeUser(Role::Admin);
        $user = $this->makeUser(Role::Requester);

        $this->actingAs($admin)->put(route('admin.users.update', $user), $this->userForm([
            'email' => $user->email,
            'role' => 'requester',
            'password' => '',
            'password_confirmation' => '',
        ]));

        $this->assertFalse((bool) $user->fresh()->must_change_password);
        Mail::assertNothingSent();
    }

    public function test_an_admin_changing_their_own_password_is_not_forced_and_not_emailed_the_password(): void
    {
        Mail::fake();
        $admin = $this->makeUser(Role::Admin);

        $this->actingAs($admin)->put(route('admin.users.update', $admin), $this->userForm([
            'email' => $admin->email,
            'role' => 'admin',
            'password' => 'MyNewSecret99',
            'password_confirmation' => 'MyNewSecret99',
        ]));

        $this->assertFalse((bool) $admin->fresh()->must_change_password);
        $this->assertTrue(Hash::check('MyNewSecret99', $admin->fresh()->password));

        Mail::assertSent(AccountChangedMail::class, function ($mail) {
            $mail->assertDontSeeInHtml('MyNewSecret99');

            return true;
        });
    }

    public function test_a_user_with_a_temporary_password_can_only_change_it_or_log_out(): void
    {
        $user = $this->makeUser(Role::Requester, ['must_change_password' => true]);

        $this->actingAs($user);

        $this->get('/home')->assertRedirect(route('account.password.edit'));
        $this->get(route('tickets.index'))->assertRedirect(route('account.password.edit'));
        $this->get(route('requester.dashboard'))->assertRedirect(route('account.password.edit'));
        $this->get(route('account.password.edit'))->assertOk();

        $this->post('/logout');
        $this->assertGuest();
    }

    public function test_the_new_password_is_validated(): void
    {
        $user = $this->makeUser(Role::Requester, ['must_change_password' => true]);

        $this->actingAs($user);

        $this->put(route('account.password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'NewSecret123',
            'password_confirmation' => 'NewSecret123',
        ])->assertSessionHasErrors('current_password');

        $this->put(route('account.password.update'), [
            'current_password' => 'password',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('password');

        $this->put(route('account.password.update'), [
            'current_password' => 'password',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->put(route('account.password.update'), [
            'current_password' => 'password',
            'password' => 'NewSecret123',
            'password_confirmation' => 'Different123',
        ])->assertSessionHasErrors('password');

        $this->assertTrue((bool) $user->fresh()->must_change_password);
    }

    public function test_choosing_your_own_password_unlocks_the_account_and_never_emails_it(): void
    {
        Mail::fake();
        $user = $this->makeUser(Role::Requester, ['must_change_password' => true]);

        $this->actingAs($user)->put(route('account.password.update'), [
            'current_password' => 'password',
            'password' => 'NewSecret123',
            'password_confirmation' => 'NewSecret123',
        ])->assertRedirect(route('home'));

        $user->refresh();
        $this->assertFalse((bool) $user->must_change_password);
        $this->assertTrue(Hash::check('NewSecret123', $user->password));

        $this->get(route('requester.dashboard'))->assertOk();

        Mail::assertSent(AccountChangedMail::class, function ($mail) use ($user) {
            $mail->assertDontSeeInHtml('NewSecret123');

            return $mail->hasTo($user->email);
        });
    }
}
