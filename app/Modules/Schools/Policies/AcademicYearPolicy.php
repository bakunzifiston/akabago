<?php

declare(strict_types=1);

namespace App\Modules\Schools\Policies;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\AcademicYear;

final class AcademicYearPolicy
{
    use Concerns;

    public function viewAny(User $user): bool
    {
        $school = $this->activeSchoolId();

        return $school !== null && $this->canView($user, $school);
    }

    public function view(User $user, AcademicYear $year): bool
    {
        return $this->canView($user, $year->school_id);
    }

    public function create(User $user): bool
    {
        $school = $this->activeSchoolId();

        return $school !== null && $this->canManage($user, $school);
    }

    public function update(User $user, AcademicYear $year): bool
    {
        return $this->canManage($user, $year->school_id);
    }
}
