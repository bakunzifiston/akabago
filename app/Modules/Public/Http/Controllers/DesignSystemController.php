<?php

declare(strict_types=1);

namespace App\Modules\Public\Http\Controllers;

use Illuminate\Contracts\View\View;

/** Developer-only style guide. Routed only in local and testing environments. */
final class DesignSystemController
{
    public function __invoke(): View
    {
        return view('public.design-system');
    }
}
