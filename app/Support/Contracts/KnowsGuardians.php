<?php

declare(strict_types=1);

namespace App\Support\Contracts;

/**
 * Lets a lower-level module ask "is this person also a parent or caregiver of a child?" without knowing anything
 * about children. The People module provides the answer; callers get a yes or no, never a child.
 */
interface KnowsGuardians
{
    public function isGuardian(int $userId): bool;
}
