<?php

declare(strict_types=1);

namespace App\Modules\Schools\Policies;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\SchoolClass;

final class SchoolClassPolicy
{
    use Concerns;

    /** Anyone in the active school may open the list. {@see SchoolClass::scopeVisibleTo()} decides which rows. */
    public function viewAny(User $user): bool
    {
        $school = $this->activeSchoolId();

        return $school !== null && $this->canView($user, $school);
    }

    public function view(User $user, SchoolClass $class): bool
    {
        if (! $this->canView($user, $class->school_id)) {
            return false;
        }

        // Teachers only see classes they are currently assigned to.
        return SchoolClass::query()->visibleTo($user)->whereKey($class->getKey())->exists();
    }

    public function create(User $user): bool
    {
        $school = $this->activeSchoolId();

        return $school !== null && $this->canManage($user, $school);
    }

    public function update(User $user, SchoolClass $class): bool
    {
        return $this->canManage($user, $class->school_id);
    }

    /** School admins, and the teachers currently assigned to the class, may invite a guardian. */
    public function inviteGuardian(User $user, SchoolClass $class): bool
    {
        return $this->canManage($user, $class->school_id) || $this->view($user, $class);
    }

    public function assignTeacher(User $user, SchoolClass $class): bool
    {
        return $this->canManage($user, $class->school_id);
    }
}
