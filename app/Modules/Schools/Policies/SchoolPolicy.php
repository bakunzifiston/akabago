<?php

declare(strict_types=1);

namespace App\Modules\Schools\Policies;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\School;
use App\Modules\Schools\Services\MembershipResolver;

final class SchoolPolicy
{
    public function __construct(private readonly MembershipResolver $memberships) {}

    /** Listing every school is for platform staff only. */
    public function viewAny(User $user): bool
    {
        return $user->isActive() && $user->isPlatformStaff();
    }

    public function create(User $user): bool
    {
        return $user->isActive() && $user->isPlatformStaff();
    }

    /** May the user switch into this school? Staff of it, or platform staff. */
    public function access(User $user, School $school): bool
    {
        return $this->memberships->canEnter($user, $school);
    }

    public function view(User $user, School $school): bool
    {
        return $this->access($user, $school);
    }

    public function update(User $user, School $school): bool
    {
        return $user->isActive() && ($user->isPlatformStaff() || $this->memberships->isSchoolAdmin($user, $school->id));
    }
}
