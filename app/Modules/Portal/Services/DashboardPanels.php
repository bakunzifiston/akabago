<?php

declare(strict_types=1);

namespace App\Modules\Portal\Services;

use App\Modules\Activities\Models\Activity;
use App\Modules\Activities\Models\ActivityVersion;
use App\Modules\Content\Models\ContentItem;
use App\Modules\Content\Models\ContentItemVersion;
use App\Modules\Identity\Models\User;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use App\Modules\People\Models\LearnerEnrollment;
use App\Modules\People\Models\ProvisionalEnrollment;
use App\Modules\Schools\Enums\MembershipType;
use App\Modules\Schools\Models\AcademicYear;
use App\Modules\Schools\Models\ClassTeacherAssignment;
use App\Modules\Schools\Models\School;
use App\Modules\Schools\Models\SchoolClass;
use App\Modules\Schools\Models\SchoolMembership;
use App\Modules\Schools\Services\MembershipResolver;
use App\Support\Audit\AuditLog;
use App\Support\Tenancy\CurrentSchool;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * What each person sees first. Built only from the signed-in person's OWN scope: a guardian's own children, a
 * teacher's own classes, the active school's totals for its administrator, the platform for platform staff.
 * Every number is a plain count of real records (never an estimate), and nothing here is about a child's
 * performance: the portal does not show attempt data to school staff.
 *
 * A person can hold several roles, so this returns every panel that applies.
 */
final class DashboardPanels
{
    public function __construct(private readonly MembershipResolver $memberships, private readonly CurrentSchool $current, private readonly ReportData $reports) {}

    /** @return array<string, array<string, mixed>> keyed by panel name, in display order */
    public function for(User $user): array
    {
        $panels = [];
        $schoolId = $this->current->id();

        if ($user->isPlatformStaff() && $user->isActive()) {
            $panels['platform'] = $this->platform();
        }

        if ($user->can('viewAny', ContentItem::class)) {
            $panels['content'] = $this->content($user);
        }

        if ($schoolId !== null && $this->memberships->canManage($user, $schoolId)) {
            $panels['school'] = $this->school();
        }

        if ($schoolId !== null && $this->memberships->activeMembership($user, $schoolId, MembershipType::Teacher) !== null) {
            $panels['teacher'] = $this->teacher($user);
        }

        $children = $this->children($user);
        $paused = Guardianship::query()->where('user_id', $user->id)->paused()->count();
        if ($children !== [] || $paused > 0) {
            $panels['guardian'] = ['children' => $children, 'paused' => $paused];
        }

        return $panels;
    }

    /** @return array<string, mixed> */
    private function platform(): array
    {
        $report = $this->reports->platform();

        return [
            'schools' => School::query()->where('status', 'active')->count(),
            'accounts' => User::query()->where('status', User::STATUS_ACTIVE)->count(),
            'suspended' => User::query()->where('status', User::STATUS_SUSPENDED)->count(),
            'learners' => $report['totals']['enrolled'],
            'classes' => $report['totals']['classes'],
            'people' => [
                ['label' => (string) __('portal.home.charts.admins'), 'value' => $report['totals']['admins'], 'tone' => 'brand'],
                ['label' => (string) __('portal.home.charts.teachers'), 'value' => $report['totals']['teachers'], 'tone' => 'grow'],
                ['label' => (string) __('portal.home.charts.families'), 'value' => $report['totals']['families'], 'tone' => 'coral'],
            ],
            'joined' => $this->monthly('learner_enrollments', 'enrolled_on', 'status', LearnerEnrollment::STATUS_ACTIVE),
            'activity' => $this->daily(),
            'per_school' => array_map(fn (array $r): array => ['label' => (string) $r['name'], 'value' => (int) $r['enrolled']], $report['rows']),
            // The newest entries of the audit trail (codes and times only; the full log is on its own page).
            'recent' => AuditLog::query()->orderByDesc('id')->limit(6)->get(['action', 'occurred_at', 'actor_user_id'])
                ->map(fn (AuditLog $a): array => ['action' => $a->action, 'at' => $a->occurred_at])->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function content(User $user): array
    {
        $inReview = ContentItemVersion::query()->where('status', ContentItemVersion::IN_REVIEW)->count();
        $waiting = ContentItemVersion::query()->where('status', ContentItemVersion::IN_REVIEW)->with(['item:id,public_id,content_code', 'translations'])->orderBy('submitted_at')->limit(5)->get();

        return [
            'status_bars' => [
                ['label' => (string) __('portal.home.status.draft'), 'value' => ContentItemVersion::query()->where('status', ContentItemVersion::DRAFT)->count()],
                ['label' => (string) __('portal.home.status.in_review'), 'value' => $inReview],
                ['label' => (string) __('portal.home.status.approved'), 'value' => ContentItemVersion::query()->where('status', ContentItemVersion::APPROVED)->count()],
                ['label' => (string) __('portal.home.status.published'), 'value' => ContentItemVersion::query()->where('status', ContentItemVersion::PUBLISHED)->count()],
            ],
            'published_months' => $this->monthly('content_item_versions', 'published_at', 'status', ContentItemVersion::PUBLISHED),
            'waiting' => $waiting->map(fn (ContentItemVersion $v): array => [
                'item' => $v->item->public_id, 'code' => (string) $v->item->content_code, 'version' => $v->version_no,
                'title' => $this->title($v),
            ])->all(),
            'in_review' => $inReview,
            'drafts' => ContentItemVersion::query()->where('status', ContentItemVersion::DRAFT)->count(),
            'published' => ContentItemVersion::query()->where('status', ContentItemVersion::PUBLISHED)->count(),
            'activity_drafts' => $user->can('viewAny', Activity::class) ? ActivityVersion::query()->where('status', ActivityVersion::DRAFT)->count() : null,
            'activities_published' => $user->can('viewAny', Activity::class) ? ActivityVersion::query()->where('status', ActivityVersion::PUBLISHED)->count() : null,
        ];
    }

    /**
     * A setup checklist for the active school. Each step is true only when a real record exists.
     *
     * @return array<string, mixed>
     */
    private function school(): array
    {
        $teachers = SchoolMembership::query()->inForce()->where('school_id', $this->current->id())->where('type', MembershipType::Teacher->value)->count();
        $classes = SchoolClass::query()->count();
        $invited = ProvisionalEnrollment::query()->where('status', ProvisionalEnrollment::STATUS_INVITED)->where('expires_at', '>', now())->count();
        $enrolled = LearnerEnrollment::query()->where('status', LearnerEnrollment::STATUS_ACTIVE)->count();

        $report = $this->reports->school((int) $this->current->id());

        return [
            'classes' => $classes,
            'teachers' => $teachers,
            'enrolled' => $enrolled,
            'invited' => $invited,
            'invitations' => [
                ['label' => (string) __('portal.home.charts.waiting'), 'value' => (int) $report['invitations']['waiting'], 'tone' => 'sun'],
                ['label' => (string) __('portal.home.charts.joined'), 'value' => (int) $report['invitations'][ProvisionalEnrollment::STATUS_ACTIVATED], 'tone' => 'grow'],
                ['label' => (string) __('portal.home.charts.declined'), 'value' => (int) $report['invitations'][ProvisionalEnrollment::STATUS_DECLINED] + (int) $report['invitations'][ProvisionalEnrollment::STATUS_CANCELLED], 'tone' => 'coral'],
                ['label' => (string) __('portal.home.charts.expired'), 'value' => (int) $report['invitations']['expired'], 'tone' => 'magic'],
            ],
            'per_class' => array_map(fn (array $c): array => ['label' => (string) $c['name'], 'value' => (int) $c['enrolled']], $report['classes']),
            'months' => array_map(fn (string $m, int $n): array => ['label' => substr($m, 5), 'value' => $n], array_keys($report['months']), array_values($report['months'])),
            'steps' => [
                ['label' => 'portal.home.steps.year', 'done' => AcademicYear::query()->exists(), 'route' => 'schools.years'],
                ['label' => 'portal.home.steps.class', 'done' => $classes > 0, 'route' => 'schools.classes'],
                ['label' => 'portal.home.steps.teacher', 'done' => $teachers > 0, 'route' => 'schools.staff'],
                ['label' => 'portal.home.steps.assign', 'done' => ClassTeacherAssignment::query()->exists(), 'route' => 'schools.classes'],
                ['label' => 'portal.home.steps.guardian', 'done' => $invited + $enrolled > 0, 'route' => 'schools.classes'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function teacher(User $user): array
    {
        $classes = SchoolClass::query()->visibleTo($user)->with(['gradeLevel', 'academicYear'])->orderBy('name')->get();
        $counts = LearnerEnrollment::query()->where('status', LearnerEnrollment::STATUS_ACTIVE)
            ->whereIn('school_class_id', $classes->pluck('id'))->selectRaw('school_class_id, count(*) as n')->groupBy('school_class_id')->pluck('n', 'school_class_id');

        $tones = ['brand', 'grow', 'coral', 'magic', 'sun', 'learn', 'bloom'];

        return [
            'split' => $classes->values()->map(fn (SchoolClass $c, int $i): array => ['label' => $c->name, 'value' => (int) ($counts[$c->id] ?? 0), 'tone' => $tones[$i % count($tones)]])->all(),
            'learners' => (int) $counts->sum(),
            'classes' => $classes->map(fn (SchoolClass $c): array => [
                'id' => $c->public_id, 'name' => $c->name, 'grade' => $c->gradeLevel->name, 'year' => $c->academicYear->name, 'learners' => (int) ($counts[$c->id] ?? 0),
            ])->all(),
        ];
    }

    /**
     * The adult's own children (or the children they help with), with the class and, only where this adult may see
     * practice history (`can_view_progress`), how often and when the child last played. Never anyone else's children.
     *
     * @return list<array<string, mixed>>
     */
    private function children(User $user): array
    {
        $links = Guardianship::query()->where('user_id', $user->id)->effective()->get()->keyBy('learner_id');
        $learners = Learner::query()->whereIn('learners.id', $links->keys())->orderBy('display_name')->get();

        $classes = DB::table('learner_enrollments as e')->join('school_classes as c', 'c.id', '=', 'e.school_class_id')->join('schools as s', 's.id', '=', 'e.school_id')
            ->whereIn('e.learner_id', $links->keys())->where('e.status', LearnerEnrollment::STATUS_ACTIVE)
            ->get(['e.learner_id', 'c.name as class', 's.name as school'])->keyBy('learner_id');

        $viewable = $links->filter(fn (Guardianship $g): bool => $g->can_view_progress)->keys();
        $plays = DB::table('activity_attempts')->whereIn('learner_id', $viewable)->selectRaw('learner_id, count(*) as n, max(occurred_at) as last_at')->groupBy('learner_id')->get()->keyBy('learner_id');

        return $learners->map(fn (Learner $l): array => [
            'id' => $l->public_id, 'name' => $l->display_name, 'archived' => $l->status === Learner::STATUS_ARCHIVED,
            'primary' => (bool) $links[$l->id]->is_primary,
            'class' => $classes[$l->id]->class ?? null, 'school' => $classes[$l->id]->school ?? null,
            'progress_visible' => $viewable->contains($l->id),
            'plays' => (int) ($plays[$l->id]->n ?? 0),
            'weekly' => $viewable->contains($l->id) ? $this->weeklyPlays($l->id) : [],
            'last_played' => isset($plays[$l->id]) ? CarbonImmutable::parse($plays[$l->id]->last_at) : null,
        ])->all();
    }

    /**
     * Practice sessions per week for the last eight weeks. Only called for a child whose adult may see practice history.
     *
     * @return list<int>
     */
    private function weeklyPlays(int $learnerId): array
    {
        $weeks = [];
        foreach (range(7, 0) as $back) {
            $start = now()->startOfWeek()->subWeeks($back);
            $weeks[] = DB::table('activity_attempts')->where('learner_id', $learnerId)->whereBetween('occurred_at', [$start, $start->copy()->endOfWeek()])->count();
        }

        return $weeks;
    }

    /**
     * The newest notifications, as sentence and time (the same wording as the Notifications page).
     *
     * @return list<array{text: string, at: CarbonInterface, read: bool}>
     */
    public function recentNotifications(User $user): array
    {
        return $user->notifications()->limit(4)->get()->map(function ($n): array {
            $kind = (string) ($n->data['kind'] ?? '');
            $key = 'portal.notifications.kinds.'.str_replace('.', '_', $kind);

            return ['text' => trans()->has($key) ? __($key, array_map('strval', (array) ($n->data['params'] ?? []))) : __('portal.notifications.unknown'), 'at' => $n->created_at, 'read' => $n->read_at !== null];
        })->all();
    }

    /**
     * Rows created per month for the last six months, as chart points. Counts only; `$where` filters one column.
     *
     * @return list<array{label: string, value: int}>
     */
    private function monthly(string $table, string $column, string $whereColumn, string $whereValue): array
    {
        $points = [];
        foreach (range(5, 0) as $back) {
            $start = now(config('akabago.display_timezone'))->startOfMonth()->subMonths($back);
            $points[] = [
                'label' => $start->translatedFormat('M'),
                'value' => DB::table($table)->where($whereColumn, $whereValue)->whereBetween($column, [$start->toDateString(), $start->copy()->endOfMonth()->toDateString().' 23:59:59'])->count(),
            ];
        }

        return $points;
    }

    /**
     * Audit-trail entries per day for the last seven days (a count of entries, nothing about who or what).
     *
     * @return list<array{label: string, value: int}>
     */
    private function daily(): array
    {
        $points = [];
        foreach (range(6, 0) as $back) {
            $day = now(config('akabago.display_timezone'))->startOfDay()->subDays($back);
            $points[] = [
                'label' => $day->translatedFormat('D'),
                'value' => AuditLog::query()->whereBetween('occurred_at', [$day->copy()->utc(), $day->copy()->endOfDay()->utc()])->count(),
            ];
        }

        return $points;
    }

    /** The item's English title when it has one, otherwise any title, otherwise its code. */
    private function title(ContentItemVersion $version): string
    {
        $titles = $version->translations->pluck('title', 'locale');

        return (string) ($titles['en'] ?? $titles->first() ?? $version->item->content_code);
    }
}
