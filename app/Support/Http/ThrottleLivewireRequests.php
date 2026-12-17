<?php

declare(strict_types=1);

namespace App\Support\Http;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every in-page Livewire action goes through one endpoint, so it gets one generous limit: 300 requests a minute
 * per signed-in person, or per address for visitors. Sensitive actions (password checks, learner PIN,
 * invitations, exports) have much stricter limits of their own; this only stops floods.
 */
final class ThrottleLivewireRequests
{
    public const PER_MINUTE = 300;

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->route()?->getName() !== 'default-livewire.update') {
            return $next($request);
        }

        $key = 'livewire:'.($request->user()?->getAuthIdentifier() ?? $request->ip());

        if (RateLimiter::tooManyAttempts($key, self::PER_MINUTE)) {
            abort(429, '', ['Retry-After' => (string) RateLimiter::availableIn($key)]);
        }

        RateLimiter::hit($key, 60);

        return $next($request);
    }
}
