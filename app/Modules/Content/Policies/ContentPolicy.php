<?php

declare(strict_types=1);

namespace App\Modules\Content\Policies;

use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;

/**
 * Who may work with content. Authors, reviewers and publishers are content administrators and the super
 * administrator. Platform administrators can read the library but not change it. The two-person rules
 * (author is not the approver) are enforced inside the actions, because they depend on who did what.
 */
final class ContentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive() && $user->hasPlatformRole(PlatformRole::SuperAdmin, PlatformRole::ContentAdmin, PlatformRole::PlatformAdmin);
    }

    /** Create, edit, submit, review, approve, publish, retire. */
    public function manage(User $user): bool
    {
        return $user->isActive() && $user->hasPlatformRole(PlatformRole::SuperAdmin, PlatformRole::ContentAdmin);
    }

    public function manageLanguages(User $user): bool
    {
        return $user->isActive() && $user->hasPlatformRole(PlatformRole::SuperAdmin, PlatformRole::ContentAdmin, PlatformRole::PlatformAdmin);
    }
}
