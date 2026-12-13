<?php

declare(strict_types=1);

namespace App\Support\Locale;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chooses the INTERFACE language for pages that have no language in the URL (login, portals):
 * the signed-in user's saved preference, then the session choice, then the browser language,
 * then the configured default. Public pages with a /{locale} prefix override this afterwards.
 */
final class ResolveInterfaceLocale
{
    public function __construct(private readonly LanguageRegistry $languages) {}

    public function handle(Request $request, Closure $next): Response
    {
        $saved = $request->user()?->locale;

        $locale = is_string($saved) && $this->languages->supports(LanguageRole::Interface, $saved)
            ? $saved
            : $this->languages->negotiateInterface($request);

        app()->setLocale($locale);

        return $next($request);
    }
}
