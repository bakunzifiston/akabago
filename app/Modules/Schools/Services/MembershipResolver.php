<?php

declare(strict_types=1);

namespace App\Modules\Schools\Services;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Enums\MembershipType;
use App\Modules\Schools\Models\School;
use App\Modules\Schools\Models\SchoolMembership;
use Illuminate\Support\Collection;

/**
 * The one place that answers "what is this user allowed to be at this school?".
 *
 * Policies, middleware and scopes all ask here, so the rules (membership in force, school not
 * suspended, user active) exist exactly once.
 */
final class MembershipResolver
{
    /** An in-force membership of the given type (or any type) at an ACTIVE school, for an ACTIVE user. */
    public function activeMembership(User $user, int $schoolId, ?MembershipType $type = null): ?SchoolMembership
    {
        if (! $user->isActive()) {
            return null;
        }

        return SchoolMembership::query()
            ->inForce()
            ->where('user_id', $user->id)
            ->where('school_id', $schoolId)
            ->when($type !== null, fn ($q) => $q->where('type', $type?->value))
            ->whereHas('school', fn ($q) => $q->where('status', School::STATUS_ACTIVE))
            ->first();
    }

    public function isMember(User $user, int $schoolId): bool
    {
        return $this->activeMembership($user, $schoolId) !== null;
    }

    public function isSchoolAdmin(User $user, int $schoolId): bool
    {
        return $this->activeMembership($user, $schoolId, MembershipType::SchoolAdmin) !== null;
    }

    /**
     * Schools the user may enter through a membership.
     *
     * @return Collection<int, School>
     */
    public function schoolsFor(User $user): Collection
    {
        if (! $user->isActive()) {
            return new Collection;
        }

        return School::query()
            ->where('status', School::STATUS_ACTIVE)
            ->whereIn('id', SchoolMembership::query()->inForce()->where('user_id', $user->id)->select('school_id'))
            ->orderBy('name')
            ->get();
    }

    /** Whether the user may act inside this school at all (as staff of it, or as platform staff). */
    public function canEnter(User $user, School $school): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        if ($user->isPlatformStaff()) {
            return true;
        }

        return $school->isActive() && $this->isMember($user, $school->id);
    }

    /** May the user manage (create/edit) school-level data in this school? */
    public function canManage(User $user, int $schoolId): bool
    {
        return $user->isActive() && ($user->isPlatformStaff() || $this->isSchoolAdmin($user, $schoolId));
    }
}
