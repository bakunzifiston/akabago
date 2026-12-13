<?php

declare(strict_types=1);

namespace App\Modules\Portal;

use App\Modules\Activities\Models\Activity;
use App\Modules\Content\Models\ContentItem;
use App\Modules\Curriculum\Models\CurriculumFramework;
use App\Modules\People\Models\Guardianship;
use App\Modules\Portal\Http\Controllers\DashboardController;
use App\Modules\Schools\Enums\MembershipType;
use App\Modules\Schools\Models\School;
use App\Modules\Schools\Services\MembershipResolver;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/** The signed-in shell: layout, navigation and dashboard. Contains no business rules of its own. */
final class PortalServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Route::middleware(['web', 'auth', 'active-school'])->prefix('app')->group(function (): void {
            Route::get('/', DashboardController::class)->name('portal.dashboard');
        });

        // Navigation depends on what the user may do in the ACTIVE school. Links are a convenience only:
        // every page and action is still authorised on the server.
        view()->composer('components.layouts.portal', function (View $view): void {
            $user = auth()->user();
            $current = app(CurrentSchool::class)->id();
            $nav = [];

            if ($user !== null) {
                $resolver = app(MembershipResolver::class);

                $nav[] = ['route' => 'curriculum.browser', 'label' => 'portal.nav.curriculum'];
                if (Guardianship::query()->where('user_id', $user->id)->where('status', Guardianship::STATUS_ACTIVE)->exists()) {
                    $nav[] = ['route' => 'guardian.learn', 'label' => 'portal.nav.learn'];
                }
                if ($user->can('viewAny', Activity::class)) {
                    $nav[] = ['route' => 'activities.library', 'label' => 'portal.nav.activities'];
                }
                if ($user->can('viewAny', ContentItem::class)) {
                    $nav[] = ['route' => 'content.library', 'label' => 'portal.nav.content'];
                }
                if ($user->can('manage-languages')) {
                    $nav[] = ['route' => 'content.languages', 'label' => 'portal.nav.languages'];
                }
                if ($user->can('create', CurriculumFramework::class)) {
                    $nav[] = ['route' => 'curriculum.manage', 'label' => 'portal.nav.curriculum_manage'];
                }

                if (Guardianship::query()->where('user_id', $user->id)->where('status', Guardianship::STATUS_ACTIVE)->exists()) {
                    $nav[] = ['route' => 'people.children', 'label' => 'portal.nav.children'];
                }

                if ($user->isPlatformStaff()) {
                    $nav[] = ['route' => 'schools.index', 'label' => 'portal.nav.schools'];
                }

                if ($current !== null) {
                    if ($resolver->canManage($user, $current)) {
                        $nav[] = ['route' => 'schools.years', 'label' => 'portal.nav.years'];
                        $nav[] = ['route' => 'schools.classes', 'label' => 'portal.nav.classes'];
                    }

                    if ($resolver->activeMembership($user, $current, MembershipType::Teacher) !== null) {
                        $nav[] = ['route' => 'schools.my-classes', 'label' => 'portal.nav.my_classes'];
                    }
                }
            }

            $view->with([
                'navigation' => $nav,
                'activeSchoolName' => $current === null ? null : School::query()->whereKey($current)->value('name'),
            ]);
        });
    }
}
