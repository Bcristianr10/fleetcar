<?php

namespace Tests\Feature;

use App\Enums\RolesEnum;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    private function makeUser(array $attributes = []): User
    {
        return $this->userWithRole(RolesEnum::Admin, ['username' => 'jperez', 'email' => 'jperez@example.com', 'password' => 'Secret123', ...$attributes]);
    }

    public function test_login_page_is_shown_to_guests(): void
    {
        $this->get(route('login'))->assertOk();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_user_can_login_with_email(): void
    {
        $user = $this->makeUser();

        $this->post(route('login.post'), ['login' => 'jperez@example.com', 'password' => 'Secret123'])
            ->assertRedirect($user->homePath());

        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_login_with_username_ignoring_case(): void
    {
        $user = $this->makeUser();

        $this->post(route('login.post'), ['login' => ' JPerez ', 'password' => 'Secret123'])->assertRedirect();

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->makeUser();

        $this->from(route('login'))
            ->post(route('login.post'), ['login' => 'jperez', 'password' => 'bad'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_unknown_user_is_rejected(): void
    {
        $this->post(route('login.post'), ['login' => 'nadie', 'password' => 'x'])->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $this->makeUser(['active' => false]);

        $this->post(route('login.post'), ['login' => 'jperez', 'password' => 'Secret123'])->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_login_requires_both_fields(): void
    {
        $this->post(route('login.post'), [])->assertSessionHasErrors(['login', 'password']);
    }

    public function test_login_is_throttled_after_six_attempts(): void
    {
        $this->makeUser();

        foreach (range(1, 6) as $ignored) {
            $this->post(route('login.post'), ['login' => 'jperez', 'password' => 'bad'])->assertStatus(302);
        }

        $this->post(route('login.post'), ['login' => 'jperez', 'password' => 'bad'])->assertStatus(429);
    }

    public function test_temporary_password_redirects_to_password_change(): void
    {
        $this->makeUser(['must_change_password' => true]);

        $this->post(route('login.post'), ['login' => 'jperez', 'password' => 'Secret123'])
            ->assertRedirect(route('password.change'));
    }

    public function test_user_with_temporary_password_is_blocked_from_other_pages(): void
    {
        $user = $this->makeUser(['must_change_password' => true]);

        $this->actingAs($user)->get('/')->assertRedirect(route('password.change'));
        $this->actingAs($user)->getJson('/')->assertStatus(423);
        $this->actingAs($user)->get(route('password.change'))->assertOk();
    }

    public function test_password_change_updates_password_and_clears_flag(): void
    {
        $user = $this->makeUser(['must_change_password' => true]);

        $this->actingAs($user)->put(route('password.update'), [
            'current_password' => 'Secret123',
            'password' => 'NewSecret456',
            'password_confirmation' => 'NewSecret456',
        ])->assertRedirect()->assertSessionHas('success');

        $user->refresh();
        $this->assertFalse($user->must_change_password);
        $this->assertTrue(Hash::check('NewSecret456', $user->password));
    }

    public function test_password_change_rejects_same_password_weak_and_wrong_current(): void
    {
        $user = $this->makeUser(['must_change_password' => true]);

        $this->actingAs($user)->put(route('password.update'), [
            'current_password' => 'Secret123', 'password' => 'Secret123', 'password_confirmation' => 'Secret123',
        ])->assertSessionHasErrors('password');

        $this->actingAs($user)->put(route('password.update'), [
            'current_password' => 'Secret123', 'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->actingAs($user)->put(route('password.update'), [
            'current_password' => 'wrong', 'password' => 'NewSecret456', 'password_confirmation' => 'NewSecret456',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue($user->refresh()->must_change_password);
    }

    public function test_password_change_page_redirects_when_not_required(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->get(route('password.change'))->assertRedirect($user->homePath());
    }

    public function test_logout_ends_session(): void
    {
        $this->actingAs($this->makeUser())->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
