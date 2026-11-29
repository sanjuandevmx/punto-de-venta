<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configurePermissions();
        $this->configureAuditListeners();
    }

    /**
     * Register every module ability as a Gate and grant them from the
     * authenticated user's role. Checks always happen on the backend.
     */
    protected function configurePermissions(): void
    {
        foreach (config('permissions.modules') as $module => $definition) {
            foreach ($definition['abilities'] as $ability => $label) {
                Gate::define("{$module}.{$ability}", fn (): bool => false);
            }
        }

        Gate::before(fn (User $user, string $ability): ?bool => $user->hasPermission($ability) ? true : null);
    }

    /**
     * Keep a trace of login, logout and registration with their actor.
     */
    protected function configureAuditListeners(): void
    {
        Event::listen(Login::class, function (Login $event): void {
            if (! $event->user instanceof User) {
                return;
            }

            $event->user->forceFill(['last_login_at' => now()])->save();

            AuditLog::record('login', 'auth', $event->user, ['guard' => $event->guard], $event->user);
        });

        Event::listen(Logout::class, function (Logout $event): void {
            if ($event->user instanceof User) {
                AuditLog::record('logout', 'auth', $event->user, ['guard' => $event->guard], $event->user);
            }
        });

        Event::listen(Registered::class, function (Registered $event): void {
            if ($event->user instanceof User) {
                AuditLog::record('register', 'auth', $event->user, actor: $event->user);
            }
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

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
