<?php

declare(strict_types=1);

namespace App\Modules\People\Services;

use App\Modules\People\Models\Guardianship;
use App\Support\Contracts\KnowsGuardians;

/** Answers yes/no only: whether a person has (or ever had) a guardian link to any child. */
final class GuardianDirectory implements KnowsGuardians
{
    public function isGuardian(int $userId): bool
    {
        return Guardianship::query()->where('user_id', $userId)->exists();
    }
}
