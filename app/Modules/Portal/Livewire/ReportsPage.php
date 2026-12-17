<?php

declare(strict_types=1);

namespace App\Modules\Portal\Livewire;

use App\Modules\Portal\Services\ReportData;
use App\Modules\Schools\Services\MembershipResolver;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Reports for the people who run things: platform staff see every school side by side; a school administrator sees
 * their own school in detail. COUNTS ONLY: nothing about any child's activity or progress (a legal decision is pending).
 */
#[Layout('components.layouts.portal')]
final class ReportsPage extends Component
{
    public function mount(AuditLogger $audit): void
    {
        [$platform, $school] = $this->scopes();
        abort_unless($platform || $school, 403);

        $audit->record('report.viewed', actorUserId: auth()->id(), schoolId: $school ? app(CurrentSchool::class)->id() : null, actorRole: $platform ? 'platform' : 'school_admin', changes: ['platform' => $platform, 'school' => $school]);
    }

    public function render(ReportData $reports): View
    {
        [$platform, $school] = $this->scopes();
        abort_unless($platform || $school, 403);

        return view('portal.reports', [
            'platform' => $platform ? $reports->platform() : null,
            'school' => $school ? $reports->school((int) app(CurrentSchool::class)->id()) : null,
        ])->title(__('portal.reports.title'));
    }

    /** @return array{0: bool, 1: bool} may see the cross-school report, may see this school's report */
    private function scopes(): array
    {
        $user = auth()->user();
        $schoolId = app(CurrentSchool::class)->id();

        return [
            $user !== null && $user->isActive() && $user->isPlatformStaff(),
            $user !== null && $schoolId !== null && app(MembershipResolver::class)->canManage($user, $schoolId),
        ];
    }
}
