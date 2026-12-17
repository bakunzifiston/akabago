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
use App\Support\Tenancy\CurrentSchool;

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
    public function __construct(private readonly MembershipResolver $memberships, private readonly CurrentSchool $current) {}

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
        return [
            'schools' => School::query()->where('status', 'active')->count(),
            'accounts' => User::query()->where('status', User::STATUS_ACTIVE)->count(),
            'suspended' => User::query()->where('status', User::STATUS_SUSPENDED)->count(),
        ];
    }

    /** @return array<string, mixed> */
    private function content(User $user): array
    {
        $inReview = ContentItemVersion::query()->where('status', ContentItemVersion::IN_REVIEW)->count();

        return [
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

        return [
            'classes' => $classes,
            'teachers' => $teachers,
            'enrolled' => $enrolled,
            'invited' => $invited,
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

        return [
            'classes' => $classes->map(fn (SchoolClass $c): array => [
                'id' => $c->public_id, 'name' => $c->name, 'grade' => $c->gradeLevel->name, 'year' => $c->academicYear->name, 'learners' => (int) ($counts[$c->id] ?? 0),
            ])->all(),
        ];
    }

    /** @return list<array{id: string, name: string, archived: bool}> */
    private function children(User $user): array
    {
        return Learner::query()
            ->whereIn('learners.id', Guardianship::query()->where('user_id', $user->id)->effective()->select('learner_id'))
            ->orderBy('display_name')->get()
            ->map(fn (Learner $l): array => ['id' => $l->public_id, 'name' => $l->display_name, 'archived' => $l->status === Learner::STATUS_ARCHIVED])->all();
    }
}
