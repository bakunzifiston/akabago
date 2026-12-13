<?php

declare(strict_types=1);

use App\Modules\Content\Http\Controllers\MediaController;
use App\Modules\Content\Livewire\ContentItemPage;
use App\Modules\Content\Livewire\ContentLibraryPage;
use App\Modules\Content\Livewire\LanguagesPage;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'active-school'])->group(function (): void {
    Route::get('/app/content', ContentLibraryPage::class)->name('content.library');
    Route::get('/app/content/{itemId}', ContentItemPage::class)->name('content.item');
    Route::get('/app/languages', LanguagesPage::class)->name('content.languages');

    // Throttled: a signed-in user could otherwise hammer it to probe for files.
    Route::get('/media/{publicId}', MediaController::class)->middleware('throttle:240,1')->name('media.show');
});
