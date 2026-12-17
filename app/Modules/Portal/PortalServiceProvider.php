<?php

declare(strict_types=1);

namespace App\Modules\Portal;

use App\Modules\Portal\Http\Controllers\ChildDataExportController;
use App\Modules\Portal\Http\Controllers\DashboardController;
use App\Modules\Portal\Http\Controllers\ReportExportController;
use App\Modules\Portal\Livewire\AccountPage;
use App\Modules\Portal\Livewire\AuditLogPage;
use App\Modules\Portal\Livewire\NotificationsPage;
use App\Modules\Portal\Livewire\ReportsPage;
use App\Modules\Portal\Livewire\SecurityPage;
use App\Modules\Portal\Livewire\UsersPage;
use App\Modules\Portal\Services\PortalNavigation;
use App\Modules\Schools\Models\School;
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
        Route::middleware(['web', 'auth'])->get('/app/account', AccountPage::class)->name('account');

        // Reports and their CSV need the active school (a school administrator's own school) and are re-authorised inside.
        Route::middleware(['web', 'auth', 'active-school'])->prefix('app')->group(function (): void {
            Route::get('/reports', ReportsPage::class)->name('reports');
            Route::get('/reports/export/{scope}', ReportExportController::class)->middleware('throttle:12,1')->name('reports.export');
        });

        // Platform staff only (re-checked inside the component on every request).
        Route::middleware(['web', 'auth'])->get('/app/users', UsersPage::class)->name('admin.users');
        Route::middleware(['web', 'auth'])->get('/app/audit', AuditLogPage::class)->name('admin.audit');

        // The portal shell (sidebar, header, role badge). What is listed depends on what the person may do in the ACTIVE
        // school; links are a convenience only, every page and action is still authorised on the server.
        view()->composer('components.layouts.portal', function (View $view): void {
            $user = auth()->user();
            $current = app(CurrentSchool::class)->id();
            $shell = $user === null ? ['groups' => [], 'role' => ['key' => 'member', 'label' => '', 'tone' => 'brand']] : app(PortalNavigation::class)->for($user, $current);

            $view->with([
                'navGroups' => $shell['groups'],
                'roleBadge' => $shell['role'],
                'unreadNotifications' => $user === null ? 0 : $user->unreadNotifications()->count(),
                'activeSchoolName' => $current === null ? null : School::query()->whereKey($current)->value('name'),
            ]);
        });
    }
}
