<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guests_can_open_the_forgot_and_reset_pages(): void
    {
        $this->get('/forgot-password')->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('auth/ForgotPassword'));
        $this->get('/reset-password/abc?email=nurse@example.test')->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('auth/ResetPassword')
            ->where('token', 'abc')
            ->where('email', 'nurse@example.test'));
    }

    public function test_a_reset_link_goes_only_to_an_active_account_and_the_answer_never_says_which(): void
    {
        Notification::fake();
        $active = User::factory()->create(['email' => 'active@example.test']);
        $inactive = User::factory()->inactive()->create(['email' => 'inactive@example.test']);

        $answers = collect(['active@example.test', 'inactive@example.test', 'nobody@example.test'])
            ->map(fn (string $email): array => $this->withHeader('Host', 'attacker.example')->postJson('/api/forgot-password', ['email' => $email])->assertOk()->json());

        $this->assertCount(1, $answers->unique());
        Notification::assertSentTo($active, ResetPassword::class, function (ResetPassword $notification) use ($active): bool {
            $url = $notification->toMail($active)->actionUrl;

            return str_starts_with($url, rtrim((string) config('app.url'), '/').'/reset-password/'.$notification->token)
                && str_contains($url, urlencode('active@example.test'));
        });
        Notification::assertNotSentTo($inactive, ResetPassword::class);
    }

    public function test_a_valid_link_sets_a_new_password_and_clears_a_temporary_one(): void
    {
        $user = User::factory()->withTemporaryPassword()->create(['email' => 'nurse@example.test']);
        $token = Password::createToken($user);

        $this->postJson('/api/reset-password', [
            'token' => $token,
            'email' => 'nurse@example.test',
            'password' => 'a-new-password-1',
            'password_confirmation' => 'a-new-password-1',
        ])->assertOk()->assertJsonPath('message', __('passwords.reset'));

        $user->refresh();
        $this->assertTrue(Hash::check('a-new-password-1', $user->password));
        $this->assertFalse($user->password_change_required);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.password_reset']);

        $this->postJson('/api/reset-password', [
            'token' => $token,
            'email' => 'nurse@example.test',
            'password' => 'another-password-2',
            'password_confirmation' => 'another-password-2',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email' => __('passwords.token')]);
    }

    public function test_a_wrong_token_changes_nothing(): void
    {
        $user = User::factory()->create(['email' => 'nurse@example.test']);
        $before = $user->password;

        $this->postJson('/api/reset-password', [
            'token' => 'not-a-token',
            'email' => 'nurse@example.test',
            'password' => 'a-new-password-1',
            'password_confirmation' => 'a-new-password-1',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->assertSame($before, $user->refresh()->password);
    }

    public function test_reset_requests_are_rate_limited(): void
    {
        Notification::fake();

        foreach (range(1, 3) as $attempt) {
            $this->postJson('/api/forgot-password', ['email' => 'someone@example.test'])->assertOk();
        }

        $this->postJson('/api/forgot-password', ['email' => 'someone@example.test'])->assertTooManyRequests();
    }

    public function test_an_administrator_can_give_a_new_temporary_password(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->administrator()->create();

        $password = $this->actingAs($admin)->postJson("/api/admin/users/{$user->id}/password")
            ->assertOk()
            ->assertJsonPath('data.password_change_required', true)
            ->json('temporary_password');

        $this->assertTrue(Hash::check($password, $user->refresh()->password));
        $this->assertTrue($user->password_change_required);
        $this->postJson("/api/admin/users/{$admin->id}/password")->assertUnprocessable();
        $this->postJson('/api/admin/users/'.User::factory()->patient()->create()->id.'/password')->assertUnprocessable();
    }

    public function test_a_facility_administrator_resets_only_their_own_staff(): void
    {
        $manager = User::factory()->facilityAdministrator()->create();
        $own = User::factory()->create(['facility_id' => $manager->facility_id]);
        $other = User::factory()->create();

        $this->actingAs($manager)->postJson("/api/admin/users/{$own->id}/password")->assertOk();
        $this->postJson("/api/admin/users/{$other->id}/password")->assertForbidden();
    }
}
