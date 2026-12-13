<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Policies;

use App\Modules\Curriculum\Models\CurriculumFramework;
use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;

final class FrameworkPolicy
{
    /** Platform administrators and content administrators prepare curriculum. */
    private function manages(User $user): bool
    {
        return $user->isActive() && $user->hasPlatformRole(PlatformRole::SuperAdmin, PlatformRole::PlatformAdmin, PlatformRole::ContentAdmin);
    }

    /** Only content administrators and the super administrator may make a framework live or retire it. */
    private function publishes(User $user): bool
    {
        return $user->isActive() && $user->hasPlatformRole(PlatformRole::SuperAdmin, PlatformRole::ContentAdmin);
    }

    /** Any signed-in user may browse ACTIVE curriculum. Managers also see drafts and retired versions. */
    public function viewAny(User $user): bool
    {
        return $user->isActive();
    }

    public function view(User $user, CurriculumFramework $framework): bool
    {
        return $user->isActive() && ($framework->status === CurriculumFramework::STATUS_ACTIVE || $this->manages($user));
    }

    public function create(User $user): bool
    {
        return $this->manages($user);
    }

    public function update(User $user, CurriculumFramework $framework): bool
    {
        return $this->manages($user);
    }

    public function activate(User $user, CurriculumFramework $framework): bool
    {
        return $this->publishes($user);
    }

    /** Correcting and approving wording. Content administrators and the super administrator only. */
    public function reviewWording(User $user): bool
    {
        return $this->publishes($user);
    }

    public function retire(User $user, CurriculumFramework $framework): bool
    {
        return $this->publishes($user);
    }
}
