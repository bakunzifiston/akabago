<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Locale\LanguageRegistry;
use App\Support\Security\ProductionGuard;
use App\Support\Tenancy\CurrentSchool;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // The school the current request/job acts for. Scoped: reset between requests and queued jobs.
        $this->app->scoped(CurrentSchool::class);

        $this->app->singleton(
            LanguageRegistry::class,
            fn (): LanguageRegistry => new LanguageRegistry((array) config('akabago.languages')),
        );
    }

    public function boot(): void
    {
        $isProduction = $this->app->isProduction();

        ProductionGuard::assertSafe($isProduction, [
            'debug' => (bool) config('app.debug'),
            'url' => (string) config('app.url'),
            'key' => config('app.key'),
            'cookie_secure' => config('session.secure'),
        ]);

        // Strong passwords for every account (applies to Password::default()).
        Password::defaults(fn (): Password => $isProduction ? Password::min(12)->mixedCase()->numbers()->uncompromised() : Password::min(12));

        // Immutable dates avoid accidental mutation bugs.
        Date::use(CarbonImmutable::class);

        // Eloquent strictness: catch lazy loading (N+1), silently discarded attributes and
        // access to missing attributes while developing and testing, never at the cost of
        // breaking production requests.
        Model::shouldBeStrict(! $isProduction);

        // `migrate:fresh`, `db:wipe` etc. must never run against production data.
        DB::prohibitDestructiveCommands($isProduction);

        if ($isProduction) {
            URL::forceHttps();
            // Links in emails (password reset, invitations) must always point at OUR address, never at whatever Host
            // header the request arrived with (host-header poisoning).
            URL::forceRootUrl((string) config('app.url'));
        }
    }
}
