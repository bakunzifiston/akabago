<?php

declare(strict_types=1);

namespace App\Modules\Public;

use App\Modules\Public\Livewire\LearningJourney;
use App\Support\Locale\SetInterfaceLocale;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/**
 * Public marketing site: unauthenticated, cacheable, SEO-visible pages.
 *
 * Module convention: one service provider per module registers its routes,
 * Livewire components and policies. See docs/phase1/architecture.md.
 */
final class PublicServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Livewire::component('public.learning-journey', LearningJourney::class);

        $this->registerRoutes();
    }

    private function registerRoutes(): void
    {
        Route::middleware('web')->group(__DIR__.'/routes.php');
    }

    /** Alias registered for readability in routes.php. */
    public function register(): void
    {
        $this->app['router']->aliasMiddleware('interface-locale', SetInterfaceLocale::class);
    }
}
