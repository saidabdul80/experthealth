<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stops deactivated accounts immediately, even with a live session, and holds
 * accounts with a temporary password on the account page until they change it.
 */
class EnsureAccountIsUsable
{
    private const array ALLOWED_BEFORE_PASSWORD_CHANGE = ['account', 'api.me', 'api.logout', 'api.password.update'];

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        if (! $user->active) {
            Auth::guard('web')->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return $request->is('api/*')
                ? response()->json(['message' => 'This account has been deactivated.'], 403)
                : redirect()->route('login');
        }

        if ($user->password_change_required && ! $request->routeIs(...self::ALLOWED_BEFORE_PASSWORD_CHANGE)) {
            return $request->is('api/*')
                ? response()->json(['message' => 'Change your temporary password before continuing.', 'code' => 'password_change_required'], 403)
                : redirect()->route('account');
        }

        return $next($request);
    }
}
