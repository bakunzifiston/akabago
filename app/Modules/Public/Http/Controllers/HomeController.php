<?php

declare(strict_types=1);

namespace App\Modules\Public\Http\Controllers;

use Illuminate\Contracts\View\View;

final class HomeController
{
    public function __invoke(): View
    {
        return view('public.home');
    }
}
