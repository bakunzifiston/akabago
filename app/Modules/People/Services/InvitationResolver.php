<?php

declare(strict_types=1);

namespace App\Modules\People\Services;

use App\Modules\People\Models\ProvisionalEnrollment;

/**
 * Finds a provisional enrolment from the secret in an invitation link.
 *
 * This is the ONE place that looks up school-scoped rows without a school context, because the person
 * following the link is not yet signed in. The secret is a high-entropy random token compared by hash,
 * so it cannot be guessed, and only OPEN invitations are returned.
 */
final class InvitationResolver
{
    public function findOpen(string $token): ?ProvisionalEnrollment
    {
        if (strlen($token) < 32 || strlen($token) > 128) {
            return null;
        }

        $invitation = ProvisionalEnrollment::query()->withoutGlobalScopes()
            ->where('token_hash', ProvisionalEnrollment::hashToken($token))
            ->first();

        return $invitation !== null && $invitation->isOpen() ? $invitation : null;
    }
}
