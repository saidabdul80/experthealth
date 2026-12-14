<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

/**
 * Password reset by email. The answer to a request is the same whether or not
 * the address belongs to an account, so the form cannot be used to find one.
 */
class PasswordResetController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);

        $status = Password::sendResetLink(['email' => $data['email'], 'active' => true]);

        if ($status === Password::RESET_LINK_SENT) {
            $this->audit->record(User::query()->where('email', $data['email'])->first(), 'auth.password_reset_requested', 'Session');
        }

        return response()->json(['message' => __('passwords.sent', ['minutes' => config('auth.passwords.users.expire')])]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::reset(
            [...$data, 'password_confirmation' => $request->input('password_confirmation'), 'active' => true],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'password_change_required' => false,
                    'remember_token' => Str::random(60),
                ])->save();
                $user->endSessions();

                event(new PasswordReset($user));
                $this->audit->record($user, 'auth.password_reset', $user);
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($status === Password::RESET_THROTTLED ? 'passwords.throttled' : 'passwords.token')]);
        }

        return response()->json(['message' => __('passwords.reset')]);
    }
}
