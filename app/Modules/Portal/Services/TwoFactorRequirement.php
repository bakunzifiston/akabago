<?php

declare(strict_types=1);

namespace App\Modules\Portal\Services;

use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\SchoolMembership;

/**
 * Who must use an authenticator app: everyone who can see or change other people's data on the platform's behalf
 * (platform roles, school administrators, teachers). Parents and guardians are encouraged but not forced.
 */
final class TwoFactorRequirement
{
    public function requiredFor(User $user): bool
    {
        if (! config('akabago.two_factor.enforce')) {
            return false;
        }

        return $user->hasPlatformRole(...PlatformRole::cases())
            || SchoolMembership::query()->inForce()->where('user_id', $user->id)->exists();
    }

    public function enrolled(User $user): bool
    {
        return $user->two_factor_secret !== null && $user->two_factor_confirmed_at !== null;
    }

    /** True when this user must set up an authenticator app before doing anything else. */
    public function mustEnrol(User $user): bool
    {
        return $this->requiredFor($user) && ! $this->enrolled($user);
    }
}
