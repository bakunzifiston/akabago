<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Policies;

use App\Modules\Curriculum\Models\SourceDocument;
use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;

final class SourceDocumentPolicy
{
    private function manages(User $user): bool
    {
        return $user->isActive() && $user->hasPlatformRole(PlatformRole::SuperAdmin, PlatformRole::PlatformAdmin, PlatformRole::ContentAdmin);
    }

    public function viewAny(User $user): bool
    {
        return $this->manages($user);
    }

    public function create(User $user): bool
    {
        return $this->manages($user);
    }

    /**
     * Two-person rule: the person who registered a source document cannot be the one who confirms that it
     * is genuine and correctly described. Only content administrators and the super administrator review.
     */
    public function review(User $user, SourceDocument $document): bool
    {
        return $user->isActive()
            && $user->hasPlatformRole(PlatformRole::SuperAdmin, PlatformRole::ContentAdmin)
            && $document->created_by_user_id !== $user->id
            && ! $document->isReviewed();
    }
}
