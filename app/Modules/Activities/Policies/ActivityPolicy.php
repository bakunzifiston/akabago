<?php

declare(strict_types=1);

namespace App\Modules\Activities\Policies;

use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;

final class ActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive() && $user->hasPlatformRole(PlatformRole::SuperAdmin, PlatformRole::ContentAdmin, PlatformRole::PlatformAdmin);
    }

    /** Create, edit, publish and retire. Platform administrators can read but not change. */
    public function manage(User $user): bool
    {
        return $user->isActive() && $user->hasPlatformRole(PlatformRole::SuperAdmin, PlatformRole::ContentAdmin);
    }
}
