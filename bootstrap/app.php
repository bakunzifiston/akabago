<?php

declare(strict_types=1);

use App\Modules\Identity\Http\Middleware\EnsureAccountIsActive;
use App\Modules\Portal\Http\Middleware\RequireTwoFactorForStaff;
use App\Support\Http\SecurityHeaders;
use App\Support\Http\ThrottleLivewireRequests;
use App\Support\Locale\ResolveInterfaceLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->appendToGroup('web', [ResolveInterfaceLocale::class, SecurityHeaders::class, EnsureAccountIsActive::class, ThrottleLivewireRequests::class, RequireTwoFactorForStaff::class]);

        // Only our own hostname is accepted outside local development and tests (see also forceRootUrl in production).
        // Patterns are regular expressions: anchored and escaped, so only exactly this hostname matches.
        $middleware->trustHosts(at: function (): array {
            $host = parse_url((string) config('app.url'), PHP_URL_HOST);

            return is_string($host) && $host !== '' ? ['^'.preg_quote($host).'$'] : [];
        }, subdomains: false);

        // Signed-out visitors to a protected page go to login. Signed-in visitors to login go to the portal.
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/app');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
