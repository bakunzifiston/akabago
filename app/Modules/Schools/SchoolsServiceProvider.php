<?php

declare(strict_types=1);

namespace App\Modules\Schools;

use App\Modules\Schools\Console\AddSchoolStaff;
use App\Modules\Schools\Http\Middleware\SetCurrentSchool;
use App\Modules\Schools\Livewire\AcademicYearsPage;
use App\Modules\Schools\Livewire\ClassesPage;
use App\Modules\Schools\Livewire\MyClassesPage;
use App\Modules\Schools\Livewire\SchoolsIndex;
use App\Modules\Schools\Livewire\StaffPage;
use App\Modules\Schools\Models\AcademicYear;
use App\Modules\Schools\Models\School;
use App\Modules\Schools\Models\SchoolClass;
use App\Modules\Schools\Policies\AcademicYearPolicy;
use App\Modules\Schools\Policies\SchoolClassPolicy;
use App\Modules\Schools\Policies\SchoolPolicy;
use App\Modules\Schools\Services\ActiveSchoolResolver;
use App\Modules\Schools\Services\MembershipResolver;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/** Schools, academic calendar, classes and staff memberships. Also owns the active-school context. */
final class SchoolsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(MembershipResolver::class);
        $this->app->scoped(ActiveSchoolResolver::class);
        $this->app['router']->aliasMiddleware('active-school', SetCurrentSchool::class);
    }

    public function boot(): void
    {
        Gate::policy(School::class, SchoolPolicy::class);
        Gate::policy(AcademicYear::class, AcademicYearPolicy::class);
        Gate::policy(SchoolClass::class, SchoolClassPolicy::class);

        Livewire::component('schools.schools-index', SchoolsIndex::class);
        Livewire::component('schools.academic-years', AcademicYearsPage::class);
        Livewire::component('schools.classes', ClassesPage::class);
        Livewire::component('schools.my-classes', MyClassesPage::class);
        Livewire::component('schools.staff', StaffPage::class);

        require __DIR__.'/routes.php';

        if ($this->app->runningInConsole()) {
            $this->commands([AddSchoolStaff::class]);
        }
    }
}
