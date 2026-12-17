<?php

declare(strict_types=1);

namespace App\Modules\Identity;

use App\Modules\Identity\Actions\ResetUserPassword;
use App\Modules\Identity\Console\CreateSuperAdmin;
use App\Modules\Identity\Console\MailTest;
use App\Modules\Identity\Console\ResetTwoFactor;
use App\Modules\Identity\Http\Controllers\LanguagePreferenceController;
use App\Modules\Identity\Listeners\AuditAuthenticationEvents;
use App\Modules\Identity\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;

/**
 * Accounts and authentication. Login, logout and password reset run on Laravel Fortify with our own
 * screens. There is deliberately no public registration here.
 */
final class IdentityServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        Fortify::loginView(fn () => view('auth.login'));
        Fortify::twoFactorChallengeView(fn () => view('auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));

        Fortify::authenticateUsing(function (Request $request): ?User {
            $user = User::query()->where('email', mb_strtolower((string) $request->input('email')))->first();

            // Always perform one password check, even for unknown emails, so response time does not
            // reveal whether an account exists.
            static $dummyHash = null;
            $hash = $user instanceof User ? $user->password : ($dummyHash ??= Hash::make(Str::random(32)));
            $passwordOk = Hash::check((string) $request->input('password'), $hash);

            return $user !== null && $passwordOk && $user->isActive() ? $user : null;
        });

        // Fortify 1.x expects the application to define these limiters. Without them sign-in would
        // be unthrottled, so they are defined here and covered by a test.
        RateLimiter::for('login', function (Request $request): Limit {
            $key = Str::lower((string) $request->input(Fortify::username())).'|'.$request->ip();

            return Limit::perMinute(5)->by($key);
        });
        RateLimiter::for('two-factor', fn (Request $request): Limit => Limit::perMinute(5)->by((string) $request->session()->get('login.id')));

        Event::subscribe(AuditAuthenticationEvents::class);

        Route::middleware('web')->get('/language/{locale}', LanguagePreferenceController::class)
            ->where('locale', '[a-z]{2,3}')
            ->name('language.switch');

        if ($this->app->runningInConsole()) {
            $this->commands([CreateSuperAdmin::class, MailTest::class, ResetTwoFactor::class]);
        }
    }
}
