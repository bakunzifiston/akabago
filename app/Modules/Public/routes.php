<?php

declare(strict_types=1);

use App\Modules\Public\Http\Controllers\DesignSystemController;
use App\Modules\Public\Http\Controllers\HomeController;
use App\Modules\Public\Http\Controllers\RootRedirectController;
use Illuminate\Support\Facades\Route;

// "/" sends the visitor to a locale-prefixed URL (remembered choice, then browser language,
// then the configured default). Locale-prefixed URLs are what search engines index.
Route::get('/', RootRedirectController::class)->name('root');

$interfaceLocale = implode('|', array_map('preg_quote', config('akabago.languages.interface.supported')));

Route::prefix('{locale}')
    ->where(['locale' => $interfaceLocale])
    ->middleware('interface-locale')
    ->group(function (): void {
        Route::get('/', HomeController::class)->name('home');

        // Living style guide for developers and designers. Never exposed outside local/testing.
        if (app()->environment(['local', 'testing'])) {
            Route::get('/design-system', DesignSystemController::class)->name('design-system');
        }
    });
