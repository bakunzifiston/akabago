<?php

declare(strict_types=1);

namespace App\Modules\Activities;

use App\Modules\Activities\Http\Middleware\LearnerModeGate;
use App\Modules\Activities\Livewire\ActivityEditorPage;
use App\Modules\Activities\Livewire\ActivityLibraryPage;
use App\Modules\Activities\Livewire\ChildPractice;
use App\Modules\Activities\Livewire\GuardianLearnPage;
use App\Modules\Activities\Models\Activity;
use App\Modules\Activities\Policies\ActivityPolicy;
use App\Modules\Activities\Services\ActivityPlayData;
use App\Modules\Activities\Services\LearnerMode;
use App\Modules\Activities\Types\ActivityTypeRegistry;
use App\Modules\Activities\Types\ListenAndChoose;
use App\Modules\Activities\Types\PictureToWord;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/** Activities, the learner player, and adult-managed learner mode. */
final class ActivitiesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // The registry of known activity types. Add a type here and it becomes available everywhere.
        $this->app->singleton(ActivityTypeRegistry::class, fn (): ActivityTypeRegistry => new ActivityTypeRegistry(new PictureToWord, new ListenAndChoose));
        $this->app->scoped(LearnerMode::class);
        $this->app->bind(ActivityPlayData::class);
    }

    public function boot(Router $router): void
    {
        Gate::policy(Activity::class, ActivityPolicy::class);

        // While an adult's session is in learner mode, the rest of the portal is out of reach.
        $router->pushMiddlewareToGroup('web', LearnerModeGate::class);

        Livewire::component('activities.guardian-learn', GuardianLearnPage::class);
        Livewire::component('activities.child-practice', ChildPractice::class);
        Livewire::component('activities.library', ActivityLibraryPage::class);
        Livewire::component('activities.editor', ActivityEditorPage::class);

        require __DIR__.'/routes.php';
    }
}
