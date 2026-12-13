<?php

declare(strict_types=1);

namespace App\Modules\Schools\Livewire\Concerns;

use App\Modules\Schools\Services\ActiveSchoolResolver;

/**
 * Livewire update requests do not re-run the page's route middleware, so every school-aware
 * component re-establishes the active school itself, from the session and with full re-validation,
 * BEFORE any query or action runs. Without this the school scope would (correctly) return nothing.
 */
trait ActsInSchool
{
    public function bootActsInSchool(): void
    {
        app(ActiveSchoolResolver::class)->apply(request());
    }
}
