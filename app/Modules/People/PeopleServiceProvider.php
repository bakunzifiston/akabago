<?php

declare(strict_types=1);

namespace App\Modules\People;

use App\Modules\People\Console\DevInvite;
use App\Modules\People\Console\PurgeProvisionalEnrollments;
use App\Modules\People\Livewire\AcceptCaregiverInvitationPage;
use App\Modules\People\Livewire\AcceptInvitationPage;
use App\Modules\People\Livewire\CaregiversPanel;
use App\Modules\People\Livewire\ChildPage;
use App\Modules\People\Livewire\ClassRosterPage;
use App\Modules\People\Livewire\MyChildrenPage;
use App\Modules\People\Models\Learner;
use App\Modules\People\Policies\LearnerPolicy;
use App\Modules\People\Services\GuardianDirectory;
use App\Support\Contracts\KnowsGuardians;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/** Guardians, children, provisional enrolment and consent. */
final class PeopleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(KnowsGuardians::class, GuardianDirectory::class);
    }

    public function boot(): void
    {
        Gate::policy(Learner::class, LearnerPolicy::class);

        Livewire::component('people.accept-invitation', AcceptInvitationPage::class);
        Livewire::component('people.accept-caregiver-invitation', AcceptCaregiverInvitationPage::class);
        Livewire::component('people.caregivers', CaregiversPanel::class);
        Livewire::component('people.my-children', MyChildrenPage::class);
        Livewire::component('people.child', ChildPage::class);
        Livewire::component('people.class-roster', ClassRosterPage::class);

        require __DIR__.'/routes.php';

        if ($this->app->runningInConsole()) {
            $this->commands([PurgeProvisionalEnrollments::class, DevInvite::class]);
        }

        $this->callAfterResolving(Schedule::class, fn (Schedule $schedule) => $schedule->command('akabago:purge-provisional')->dailyAt('02:30')->onOneServer());
    }
}
