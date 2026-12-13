<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Support\Locale\LanguageRegistry;
use App\Support\Locale\LanguageRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Remembers the INTERFACE language choice for pages without a language in the URL (login, portals).
 * Signed-in users also get it saved on their account. Content language is never touched here.
 */
final class LanguagePreferenceController
{
    public function __invoke(Request $request, LanguageRegistry $languages, string $locale): RedirectResponse
    {
        abort_unless($languages->supports(LanguageRole::Interface, $locale), 404);

        $request->session()->put('interface_locale', $locale);

        $user = $request->user();
        if ($user !== null) {
            $user->forceFill(['locale' => $locale])->saveQuietly();
        }

        return redirect($this->safeReturnUrl($request));
    }

    /** Only return to a page on this same site, never to an arbitrary external address. */
    private function safeReturnUrl(Request $request): string
    {
        $previous = url()->previous();
        $host = parse_url($previous, PHP_URL_HOST);

        return $host === $request->getHost() ? $previous : url('/');
    }
}
