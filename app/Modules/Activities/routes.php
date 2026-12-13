<?php

declare(strict_types=1);

use App\Modules\Activities\Http\Controllers\AttemptController;
use App\Modules\Activities\Http\Controllers\ExitLearnerModeController;
use App\Modules\Activities\Http\Controllers\LearnerHomeController;
use App\Modules\Activities\Http\Controllers\PlayController;
use App\Modules\Activities\Livewire\ActivityEditorPage;
use App\Modules\Activities\Livewire\ActivityLibraryPage;
use App\Modules\Activities\Livewire\GuardianLearnPage;
use Illuminate\Support\Facades\Route;

// Authoring (staff)
Route::middleware(['web', 'auth', 'active-school'])->prefix('app')->group(function (): void {
    Route::get('/activities', ActivityLibraryPage::class)->name('activities.library');
    Route::get('/activities/{activityId}', ActivityEditorPage::class)->name('activities.editor');
    // The grown-up's start page. Deliberately NOT a "learn.*" route, so a child in learner mode cannot reach it.
    Route::get('/learn', GuardianLearnPage::class)->name('guardian.learn');
});

// The learner area. Every route name starts with "learn." (the learner-mode gate relies on that).
Route::middleware(['web', 'auth', 'throttle:240,1'])->prefix('learn')->group(function (): void {
    Route::get('/', LearnerHomeController::class)->name('learn.home');
    Route::get('/activity/{publicId}', PlayController::class)->name('learn.play');
    Route::post('/attempts', AttemptController::class)->name('learn.attempts');
    Route::get('/grown-ups', [ExitLearnerModeController::class, 'show'])->name('learn.exit');
    Route::post('/grown-ups', [ExitLearnerModeController::class, 'verify'])->name('learn.exit.verify');
});
