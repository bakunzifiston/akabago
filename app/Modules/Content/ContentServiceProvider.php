<?php

declare(strict_types=1);

namespace App\Modules\Content;

use App\Modules\Content\Console\MediaScanCheck;
use App\Modules\Content\Livewire\ContentItemPage;
use App\Modules\Content\Livewire\ContentLibraryPage;
use App\Modules\Content\Livewire\LanguagesPage;
use App\Modules\Content\Models\ContentItem;
use App\Modules\Content\Policies\ContentPolicy;
use App\Modules\Content\Services\ClamAvMediaScanner;
use App\Modules\Content\Services\MediaScanner;
use App\Modules\Content\Services\StructuralMediaScanner;
use App\Modules\Content\Services\UnconfiguredAntivirusScanner;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/** Learning content: items, versions, wording, media, and the review and publishing workflow. */
final class ContentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Structure is always checked. ClamAV (MEDIA_SCANNER=clamav) adds a real antivirus scan. Where antivirus is
        // required (production default) and not configured, uploads are refused rather than accepted unscanned.
        $this->app->bind(MediaScanner::class, function ($app): MediaScanner {
            $config = (array) config('akabago.media');

            if (($config['scanner'] ?? 'structural') === 'clamav') {
                return ClamAvMediaScanner::forAddress((string) $config['clamav_address'], (int) $config['clamav_timeout'], new StructuralMediaScanner, $app->make(AuditLogger::class));
            }

            return ($config['require_antivirus'] ?? false) ? new UnconfiguredAntivirusScanner : new StructuralMediaScanner;
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([MediaScanCheck::class]);
        }

        Gate::policy(ContentItem::class, ContentPolicy::class);
        Gate::define('manage-languages', [ContentPolicy::class, 'manageLanguages']);

        Livewire::component('content.library', ContentLibraryPage::class);
        Livewire::component('content.item', ContentItemPage::class);
        Livewire::component('content.languages', LanguagesPage::class);

        require __DIR__.'/routes.php';
    }
}
