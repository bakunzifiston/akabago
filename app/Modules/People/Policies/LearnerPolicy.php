<?php

declare(strict_types=1);

namespace App\Modules\People\Policies;

use App\Modules\Identity\Models\User;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;

final class LearnerPolicy
{
    /** Anyone who can reach the learner through a sanctioned path (see Learner::scopeVisibleTo). */
    public function view(User $user, Learner $learner): bool
    {
        return Learner::query()->visibleTo($user)->whereKey($learner->getKey())->exists();
    }

    /** Only a guardian with the matching permission. Staff, platform staff and content admins never. */
    public function withdrawConsent(User $user, Learner $learner): bool
    {
        return $this->guardianCan($user, $learner, 'can_consent');
    }

    /** Correct the profile: a guardian allowed to manage it, while the profile is active. */
    public function correctProfile(User $user, Learner $learner): bool
    {
        return $learner->status === Learner::STATUS_ACTIVE && $this->guardianCan($user, $learner, 'can_manage_profile');
    }

    /** Invite, cancel or remove other adults: only a guardian who holds that permission, while the profile is active. */
    public function manageCaregivers(User $user, Learner $learner): bool
    {
        return $learner->status === Learner::STATUS_ACTIVE && $this->guardianCan($user, $learner, 'can_manage_caregivers');
    }

    public function delete(User $user, Learner $learner): bool
    {
        return $this->guardianCan($user, $learner, 'can_consent') && $this->guardianCan($user, $learner, 'can_manage_profile');
    }

    private function guardianCan(User $user, Learner $learner, string $flag): bool
    {
        return $user->isActive() && Guardianship::query()
            ->where('learner_id', $learner->id)->where('user_id', $user->id)
            ->effective()->where($flag, true)->exists();
    }
}
