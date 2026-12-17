<?php

declare(strict_types=1);

namespace App\Modules\Portal\Services;

use App\Modules\Identity\Models\User;
use App\Modules\People\Models\LearnerEnrollment;
use App\Modules\People\Models\ProvisionalEnrollment;
use App\Modules\Schools\Enums\MembershipType;
use App\Modules\Schools\Models\ClassTeacherAssignment;
use App\Modules\Schools\Models\School;
use App\Modules\Schools\Models\SchoolClass;
use App\Modules\Schools\Models\SchoolMembership;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\DB;

/**
 * Operational reports: HOW MANY of things exist, never anything about a child.
 *
 * What is deliberately NOT here: attempts, scores, progress, names or any per-child figure. Showing a child's
 * activity to school staff or the platform needs a legal decision that has not been made. Every number is a plain
 * count of real records, never an estimate, so there is nothing to misread as a result.
 */
final class ReportData
{
    public function __construct(private readonly CurrentSchool $current) {}

    /**
     * Every school side by side. Platform staff only (the caller checks). Uses aggregate queries that ignore the
     * per-school filter on purpose: a platform administrator may see counts for all schools.
     *
     * @return array{rows: list<array<string, int|string>>, totals: array<string, int>, accounts: array<string, int>}
     */
    public function platform(): array
    {
        $today = now(config('akabago.display_timezone'))->toDateString();

        $staff = DB::table('school_memberships')->where('status', SchoolMembership::STATUS_ACTIVE)->whereDate('started_on', '<=', $today)
            ->where(fn ($q) => $q->whereNull('ended_on')->orWhereDate('ended_on', '>=', $today))
            ->selectRaw('school_id, type, count(*) as n')->groupBy('school_id', 'type')->get()->groupBy('school_id');

        $classes = DB::table('school_classes')->where('status', 'active')->selectRaw('school_id, count(*) as n')->groupBy('school_id')->pluck('n', 'school_id');
        $enrolled = DB::table('learner_enrollments')->where('status', LearnerEnrollment::STATUS_ACTIVE)->selectRaw('school_id, count(*) as n')->groupBy('school_id')->pluck('n', 'school_id');
        $invited = DB::table('provisional_enrollments')->where('status', ProvisionalEnrollment::STATUS_INVITED)->where('expires_at', '>', now())
            ->selectRaw('school_id, count(*) as n')->groupBy('school_id')->pluck('n', 'school_id');
        $families = DB::table('guardianships as g')->join('learner_enrollments as e', 'e.learner_id', '=', 'g.learner_id')
            ->where('e.status', LearnerEnrollment::STATUS_ACTIVE)->where('g.status', 'active')->where('g.is_primary', true)
            ->selectRaw('e.school_id, count(distinct g.user_id) as n')->groupBy('e.school_id')->pluck('n', 'e.school_id');

        $rows = [];
        foreach (School::query()->orderBy('name')->get() as $school) {
            $byType = ($staff[$school->id] ?? collect())->pluck('n', 'type');
            $rows[] = [
                'name' => $school->name, 'status' => $school->status,
                'admins' => (int) ($byType[MembershipType::SchoolAdmin->value] ?? 0), 'teachers' => (int) ($byType[MembershipType::Teacher->value] ?? 0),
                'classes' => (int) ($classes[$school->id] ?? 0), 'enrolled' => (int) ($enrolled[$school->id] ?? 0),
                'families' => (int) ($families[$school->id] ?? 0), 'invited' => (int) ($invited[$school->id] ?? 0),
            ];
        }

        $totals = ['schools' => count($rows)];
        foreach (['admins', 'teachers', 'classes', 'enrolled', 'families', 'invited'] as $k) {
            $totals[$k] = array_sum(array_column($rows, $k));
        }

        return [
            'rows' => $rows,
            'totals' => $totals,
            'accounts' => [
                'active' => User::query()->where('status', User::STATUS_ACTIVE)->count(),
                'suspended' => User::query()->where('status', User::STATUS_SUSPENDED)->count(),
            ],
        ];
    }

    /**
     * One school, in detail. Runs inside the school's own context, so the usual isolation applies.
     *
     * @return array{school: string, headline: array<string, int>, classes: list<array<string, int|string|null>>, invitations: array<string, int>, months: array<string, int>}
     */
    public function school(int $schoolId): array
    {
        return $this->current->runAs($schoolId, function () use ($schoolId): array {
            $classes = SchoolClass::query()->with(['gradeLevel', 'academicYear'])->orderBy('name')->get();
            $counts = LearnerEnrollment::query()->where('status', LearnerEnrollment::STATUS_ACTIVE)->selectRaw('school_class_id, count(*) as n')->groupBy('school_class_id')->pluck('n', 'school_class_id');
            $teachers = ClassTeacherAssignment::query()->with('membership.user:id,name')->whereNull('ends_on')->get()->groupBy('school_class_id');

            $statuses = ProvisionalEnrollment::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
            // An invitation past its date counts as expired even before the nightly clean-up closes it.
            $waiting = ProvisionalEnrollment::query()->where('status', ProvisionalEnrollment::STATUS_INVITED)->where('expires_at', '>', now())->count();
            $invitations = ['waiting' => $waiting];
            foreach ([ProvisionalEnrollment::STATUS_ACTIVATED, ProvisionalEnrollment::STATUS_DECLINED, ProvisionalEnrollment::STATUS_CANCELLED] as $status) {
                $invitations[$status] = (int) ($statuses[$status] ?? 0);
            }
            $invitations['expired'] = (int) ($statuses[ProvisionalEnrollment::STATUS_EXPIRED] ?? 0)
                + ProvisionalEnrollment::query()->where('status', ProvisionalEnrollment::STATUS_INVITED)->where('expires_at', '<=', now())->count();

            $months = [];
            foreach (range(5, 0) as $back) {
                $start = now(config('akabago.display_timezone'))->startOfMonth()->subMonths($back);
                $months[$start->format('Y-m')] = LearnerEnrollment::query()->where('status', LearnerEnrollment::STATUS_ACTIVE)
                    ->whereBetween('enrolled_on', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])->count();
            }

            $staff = SchoolMembership::query()->inForce()->where('school_id', $schoolId)->selectRaw('type, count(*) as n')->groupBy('type')->pluck('n', 'type');

            return [
                'school' => (string) School::query()->whereKey($schoolId)->value('name'),
                'headline' => [
                    'classes' => $classes->count(), 'teachers' => (int) ($staff[MembershipType::Teacher->value] ?? 0), 'admins' => (int) ($staff[MembershipType::SchoolAdmin->value] ?? 0),
                    'enrolled' => (int) $counts->sum(), 'invited' => $waiting,
                ],
                'classes' => $classes->map(fn (SchoolClass $c): array => [
                    'name' => $c->name, 'level' => $c->gradeLevel->name, 'year' => $c->academicYear->name, 'capacity' => $c->capacity,
                    'enrolled' => (int) ($counts[$c->id] ?? 0),
                    'teachers' => ($teachers[$c->id] ?? collect())->map(fn ($a): string => $a->membership->user->name)->unique()->implode(', '),
                ])->all(),
                'invitations' => $invitations,
                'months' => $months,
            ];
        });
    }

    /**
     * The same numbers as CSV rows (header first), for download. Counts only.
     *
     * @param  array<string, mixed>  $report  from platform() or school()
     * @return list<list<string|int>>
     */
    public function platformCsv(array $report): array
    {
        $rows = [['School', 'Status', 'School administrators', 'Teachers', 'Active classes', 'Learners in classes', 'Families', 'Invitations waiting']];
        foreach ($report['rows'] as $r) {
            $rows[] = [$r['name'], $r['status'], $r['admins'], $r['teachers'], $r['classes'], $r['enrolled'], $r['families'], $r['invited']];
        }
        $t = $report['totals'];
        $rows[] = ['All schools ('.$t['schools'].')', '', $t['admins'], $t['teachers'], $t['classes'], $t['enrolled'], $t['families'], $t['invited']];

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $report
     * @return list<list<string|int>>
     */
    public function schoolCsv(array $report): array
    {
        $rows = [['Class', 'Level', 'Academic year', 'Teachers', 'Learners', 'Capacity']];
        foreach ($report['classes'] as $c) {
            $rows[] = [$c['name'], $c['level'], $c['year'], $c['teachers'], $c['enrolled'], $c['capacity'] ?? ''];
        }

        return $rows;
    }
}
