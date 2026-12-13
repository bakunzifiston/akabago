<?php

declare(strict_types=1);

namespace App\Modules\Curriculum;

use App\Modules\Curriculum\Livewire\CurriculumBrowserPage;
use App\Modules\Curriculum\Livewire\ManageCurriculumPage;
use App\Modules\Curriculum\Livewire\ManageLevelsPage;
use App\Modules\Curriculum\Livewire\ReviewWordingPage;
use App\Modules\Curriculum\Models\CurriculumFramework;
use App\Modules\Curriculum\Models\SourceDocument;
use App\Modules\Curriculum\Policies\FrameworkPolicy;
use App\Modules\Curriculum\Policies\SourceDocumentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/**
 * Curriculum reference data: levels, languages, source documents, versioned frameworks, learning areas,
 * competencies, skills and outcomes. The system ships with NO curriculum content. Everything arrives
 * through a validated import from a reviewed source document.
 */
final class CurriculumServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(CurriculumFramework::class, FrameworkPolicy::class);
        Gate::policy(SourceDocument::class, SourceDocumentPolicy::class);

        Livewire::component('curriculum.browser', CurriculumBrowserPage::class);
        Livewire::component('curriculum.manage', ManageCurriculumPage::class);
        Livewire::component('curriculum.levels', ManageLevelsPage::class);
        Livewire::component('curriculum.wording', ReviewWordingPage::class);

        require __DIR__.'/routes.php';
    }
}
