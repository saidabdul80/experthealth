<?php

namespace App\Providers;

use App\Contracts\AIClient;
use App\Enums\RolePermissionKey;
use App\Models\DiagnosisRule;
use App\Models\User;
use App\Services\AI\OpenAIClient;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AIClient::class, OpenAIClient::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();
        $this->configureRateLimiting();
    }

    /**
     * System administration. Clinical records are governed by model policies.
     */
    protected function configureAuthorization(): void
    {
        Gate::define('administer', fn (User $user): bool => $user->active && $user->isAdministrator());
        foreach (RolePermissionKey::cases() as $permission) {
            Gate::define($permission->value, fn (User $user): bool => $user->hasPermission($permission));
        }
        Gate::define('view-managed-facilities', fn (User $user): bool => $user->hasPermission(RolePermissionKey::ManageFacilities)
            || $user->hasPermission(RolePermissionKey::ManageUsers)
            || $user->hasPermission(RolePermissionKey::ManageRoles),
        );
        Gate::define('view-clinical-content', fn (User $user): bool => $user->can('viewAny', DiagnosisRule::class));
    }

    protected function configureRateLimiting(): void
    {
        RateLimiter::for('login', fn (Request $request): Limit => Limit::perMinute(5)->by(
            Str::transliterate(Str::lower($request->string('email')->toString()).'|'.$request->ip()),
        ));

        RateLimiter::for('password-reset', fn (Request $request): array => [
            Limit::perMinute(3)->by('reset:'.Str::transliterate(Str::lower($request->string('email')->toString()).'|'.$request->ip())),
            Limit::perHour(20)->by('reset-ip:'.$request->ip()),
        ]);

        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(240)->by(
            (string) ($request->user()->id ?? $request->ip()),
        ));

        RateLimiter::for('ai', fn (Request $request): array => [
            Limit::perMinute((int) config('openai.requests_per_minute'))->by('ai-minute:'.$request->user()?->id),
            Limit::perDay((int) config('openai.requests_per_day'))->by('ai-day:'.$request->user()?->id),
        ]);

        RateLimiter::for('docs-chat', function (Request $request): array {
            $visitor = hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'));

            return [
                Limit::perMinute(max(1, (int) config('documentation.chat.requests_per_minute')))->by('docs-minute:'.$visitor),
                Limit::perDay(max(1, (int) config('documentation.chat.requests_per_day')))->by('docs-day:'.$visitor),
                Limit::perDay(max(1, (int) config('documentation.chat.total_requests_per_day')))->by('docs-total'),
            ];
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        URL::forceHttps(app()->isProduction());

        // Reset links use the configured address, never the request's Host
        // header, which a sender could forge to capture a reset token.
        ResetPassword::createUrlUsing(fn (User $user, string $token): string => rtrim((string) config('app.url'), '/')
            .route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()], false));

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
