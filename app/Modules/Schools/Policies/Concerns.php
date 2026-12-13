<?php

declare(strict_types=1);

namespace App\Modules\Schools\Policies;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Services\MembershipResolver;
use App\Support\Tenancy\CurrentSchool;

/** Shared checks for school-owned records. Every rule requires the record's school to be the ACTIVE school. */
trait Concerns
{
    private function resolver(): MembershipResolver
    {
        return app(MembershipResolver::class);
    }

    private function activeSchoolId(): ?int
    {
        return app(CurrentSchool::class)->id();
    }

    /** Is the record in the school the user is currently acting for? */
    private function inActiveSchool(int $schoolId): bool
    {
        return $this->activeSchoolId() === $schoolId;
    }

    /** Any in-force member of the record's school, or platform staff acting in that school. */
    private function canView(User $user, int $schoolId): bool
    {
        return $this->inActiveSchool($schoolId)
            && ($user->isPlatformStaff() ? $user->isActive() : $this->resolver()->isMember($user, $schoolId));
    }

    private function canManage(User $user, int $schoolId): bool
    {
        return $this->inActiveSchool($schoolId) && $this->resolver()->canManage($user, $schoolId);
    }
}
