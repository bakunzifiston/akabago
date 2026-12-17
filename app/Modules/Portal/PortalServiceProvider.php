<?php

declare(strict_types=1);

namespace App\Modules\Portal;

use App\Modules\Activities\Models\Activity;
use App\Modules\Content\Models\ContentItem;
use App\Modules\Curriculum\Models\CurriculumFramework;
use App\Modules\People\Models\Guardianship;
use App\Modules\Portal\Http\Controllers\ChildDataExportController;
use App\Modules\Portal\Http\Controllers\DashboardController;
use App\Modules\Portal\Livewire\AuditLogPage;
use App\Modules\Portal\Livewire\NotificationsPage;
use App\Modules\Portal\Livewire\SecurityPage;
use App\Modules\Portal\Livewire\UsersPage;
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

        Route::middleware(['web', 'auth', 'password.confirm', 'throttle:6,1'])->get('/app/children/{learnerId}/export', ChildDataExportController::class)->name('people.child.export');

        // Needs only a signed-in user (no active school): staff without an authenticator app are sent here.
        Route::middleware(['web', 'auth'])->get('/app/security', SecurityPage::class)->name('security');

        Route::middleware(['web', 'auth'])->get('/app/notifications', NotificationsPage::class)->name('notifications');

        // Platform staff only (re-checked inside the component on every request).
        Route::middleware(['web', 'auth'])->get('/app/users', UsersPage::class)->name('admin.users');
        Route::middleware(['web', 'auth'])->get('/app/audit', AuditLogPage::class)->name('admin.audit');

        // Navigation depends on what the user may do in the ACTIVE school. Links are a convenience only:
        // every page and action is still authorised on the server.
        view()->composer('components.layouts.portal', function (View $view): void {
            $user = auth()->user();
            $current = app(CurrentSchool::class)->id();
            $nav = [];

            if ($user !== null) {
                $resolver = app(MembershipResolver::class);

                $nav[] = ['route' => 'curriculum.browser', 'label' => 'portal.nav.curriculum'];
                $nav[] = ['route' => 'security', 'label' => 'portal.nav.security'];
                if (Guardianship::query()->where('user_id', $user->id)->effective()->exists()) {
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
                    // Includes a caregiver whose access is paused, so they can see why the child is not listed.
                    $nav[] = ['route' => 'people.children', 'label' => 'portal.nav.children'];
                }

                if ($user->isPlatformStaff()) {
                    $nav[] = ['route' => 'schools.index', 'label' => 'portal.nav.schools'];
                    $nav[] = ['route' => 'admin.users', 'label' => 'portal.nav.users'];
                    $nav[] = ['route' => 'admin.audit', 'label' => 'portal.nav.audit'];
                }

                if ($current !== null) {
                    if ($resolver->canManage($user, $current)) {
                        $nav[] = ['route' => 'schools.years', 'label' => 'portal.nav.years'];
                        $nav[] = ['route' => 'schools.classes', 'label' => 'portal.nav.classes'];
                        $nav[] = ['route' => 'schools.staff', 'label' => 'portal.nav.staff'];
                    }

                    if ($resolver->activeMembership($user, $current, MembershipType::Teacher) !== null) {
                        $nav[] = ['route' => 'schools.my-classes', 'label' => 'portal.nav.my_classes'];
                    }
                }
            }

            $view->with([
                'navigation' => $nav,
                'unreadNotifications' => $user === null ? 0 : $user->unreadNotifications()->count(),
                'activeSchoolName' => $current === null ? null : School::query()->whereKey($current)->value('name'),
            ]);
        });
    }
}
