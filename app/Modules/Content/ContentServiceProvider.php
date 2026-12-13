<?php

declare(strict_types=1);

namespace App\Modules\Content;

use App\Modules\Content\Livewire\ContentItemPage;
use App\Modules\Content\Livewire\ContentLibraryPage;
use App\Modules\Content\Livewire\LanguagesPage;
use App\Modules\Content\Models\ContentItem;
use App\Modules\Content\Policies\ContentPolicy;
use App\Modules\Content\Services\MediaScanner;
use App\Modules\Content\Services\StructuralMediaScanner;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/** Learning content: items, versions, wording, media, and the review and publishing workflow. */
final class ContentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Replace with a ClamAV-backed implementation when hosting allows. Until then only structure is checked.
        $this->app->bind(MediaScanner::class, StructuralMediaScanner::class);
    }

    public function boot(): void
    {
        Gate::policy(ContentItem::class, ContentPolicy::class);
        Gate::define('manage-languages', [ContentPolicy::class, 'manageLanguages']);

        Livewire::component('content.library', ContentLibraryPage::class);
        Livewire::component('content.item', ContentItemPage::class);
        Livewire::component('content.languages', LanguagesPage::class);

        require __DIR__.'/routes.php';
    }
}
