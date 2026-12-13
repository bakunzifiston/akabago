<?php

declare(strict_types=1);

namespace App\Support\Locale;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the INTERFACE language from the `{locale}` route parameter.
 *
 * Only the interface language is touched. Learning content language, language of
 * instruction and audio language are separate concepts and are never changed here.
 */
final class SetInterfaceLocale
{
    public function __construct(private readonly LanguageRegistry $languages) {}

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->route('locale');

        if (! is_string($locale) || ! $this->languages->supports(LanguageRole::Interface, $locale)) {
            abort(404);
        }

        app()->setLocale($locale);
        URL::defaults(['locale' => $locale]);

        if ($request->hasSession()) {
            $request->session()->put('interface_locale', $locale);
        }

        return $next($request);
    }
}
