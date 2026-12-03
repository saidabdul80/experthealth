<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_active_user_signs_in_with_a_session(): void
    {
        $user = User::factory()->create(['email' => 'nurse@example.test']);

        $this->postJson('/api/login', ['email' => 'nurse@example.test', 'password' => 'password'], ['Origin' => config('app.url')])
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonMissingPath('data.password');

        $this->assertAuthenticatedAs($user, 'web');
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login', 'actor_id' => $user->id]);
    }

    public function test_sign_in_works_on_whichever_port_serves_the_application(): void
    {
        $user = User::factory()->clinician()->create();

        $this->withHeader('Origin', 'http://127.0.0.1:8099')
            ->postJson('http://127.0.0.1:8099/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk();

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_other_origins_do_not_get_a_session(): void
    {
        $user = User::factory()->clinician()->create();

        $this->withHeader('Origin', 'https://attacker.example')
            ->postJson('http://127.0.0.1:8099/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertCookieMissing((string) config('session.cookie'));
    }

    public function test_deactivated_user_cannot_sign_in(): void
    {
        User::factory()->inactive()->create(['email' => 'gone@example.test']);

        $this->postJson('/api/login', ['email' => 'gone@example.test', 'password' => 'password'], ['Origin' => config('app.url')])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'These credentials do not match an active account.']);

        $this->assertGuest('web');
    }

    public function test_sixth_login_attempt_in_a_minute_returns_429(): void
    {
        $attempt = fn () => $this->postJson('/api/login', ['email' => 'x@example.test', 'password' => 'wrong'], ['Origin' => config('app.url')]);

        foreach (range(1, 5) as $ignored) {
            $attempt()->assertUnprocessable();
        }

        $attempt()->assertTooManyRequests();
    }

    public function test_protected_endpoint_returns_401_without_a_session(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
    }

    public function test_deactivation_ends_access_for_a_live_session(): void
    {
        $this->actingAs(User::factory()->inactive()->create())
            ->getJson('/api/patients')
            ->assertForbidden()
            ->assertJsonPath('message', 'This account has been deactivated.');
    }

    public function test_temporary_password_blocks_the_api_until_it_is_changed(): void
    {
        $user = User::factory()->withTemporaryPassword()->create();

        $this->actingAs($user)->getJson('/api/patients')->assertForbidden()->assertJsonPath('code', 'password_change_required');

        $this->actingAs($user)->putJson('/api/me/password', [
            'current_password' => 'password',
            'password' => 'a-better-passphrase',
            'password_confirmation' => 'a-better-passphrase',
        ])->assertOk();

        $this->assertTrue(Hash::check('a-better-passphrase', $user->refresh()->password));
        $this->actingAs($user)->getJson('/api/patients')->assertOk();
    }
}
