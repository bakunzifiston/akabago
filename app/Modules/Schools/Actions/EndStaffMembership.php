<?php

declare(strict_types=1);

namespace App\Modules\Schools\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\ClassTeacherAssignment;
use App\Modules\Schools\Models\SchoolMembership;
use App\Modules\Schools\Services\MembershipResolver;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Ends a staff member's role at the ACTIVE school. Access stops at once (the membership is no longer in force)
 * and their open class assignments end the same day, so a teacher who leaves stops seeing rosters. The record
 * is kept, not deleted, so the history stays truthful. Nobody can end their own membership here, which
 * prevents a school locking itself out by accident.
 */
final class EndStaffMembership
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly CurrentSchool $current,
        private readonly MembershipResolver $memberships,
    ) {}

    public function handle(User $actor, int $membershipId): void
    {
        $schoolId = $this->current->id() ?? throw new AuthorizationException;

        if (! $this->memberships->canManage($actor, $schoolId)) {
            throw new AuthorizationException;
        }

        // Looked up INSIDE the active school: another school's membership id is simply "not found".
        $membership = SchoolMembership::query()->where('school_id', $schoolId)->findOrFail($membershipId);

        if ($membership->user_id === $actor->id) {
            throw ValidationException::withMessages(['staff' => __('portal.staff.cannot_end_self')]);
        }

        // A school administrator cannot remove platform staff's own administrator role.
        if ($membership->type->value === 'school_admin' && ! $actor->isPlatformStaff()) {
            throw new AuthorizationException;
        }

        $today = now(config('akabago.display_timezone'))->toDateString();

        DB::transaction(function () use ($actor, $membership, $schoolId, $today): void {
            $membership->forceFill(['status' => SchoolMembership::STATUS_ENDED, 'ended_on' => $today])->save();

            ClassTeacherAssignment::query()->withoutGlobalScopes()
                ->where('school_membership_id', $membership->id)->whereNull('ends_on')->update(['ends_on' => $today]);

            $this->audit->record('school_membership.ended', $membership, actorUserId: $actor->id, schoolId: $schoolId, changes: ['type' => $membership->type->value, 'user_id' => $membership->user_id]);
        });
    }
}
