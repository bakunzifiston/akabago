<?php

declare(strict_types=1);

namespace App\Modules\Public\Http\Controllers;

use App\Support\Locale\LanguageRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class RootRedirectController
{
    public function __invoke(Request $request, LanguageRegistry $languages): RedirectResponse
    {
        return redirect()
            ->route('home', ['locale' => $languages->negotiateInterface($request)])
            ->header('Vary', 'Accept-Language, Cookie');
    }
}
