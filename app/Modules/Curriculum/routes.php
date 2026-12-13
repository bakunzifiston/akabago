<?php

declare(strict_types=1);

use App\Modules\Curriculum\Livewire\CurriculumBrowserPage;
use App\Modules\Curriculum\Livewire\ManageCurriculumPage;
use App\Modules\Curriculum\Livewire\ManageLevelsPage;
use App\Modules\Curriculum\Livewire\ReviewWordingPage;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'active-school'])->prefix('app/curriculum')->group(function (): void {
    Route::get('/', CurriculumBrowserPage::class)->name('curriculum.browser');
    Route::get('/manage', ManageCurriculumPage::class)->name('curriculum.manage');
    Route::get('/levels', ManageLevelsPage::class)->name('curriculum.levels');
    Route::get('/wording', ReviewWordingPage::class)->name('curriculum.wording');
});
