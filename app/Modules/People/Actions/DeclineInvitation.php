<?php

declare(strict_types=1);

namespace App\Modules\People\Actions;

use App\Modules\People\Models\ProvisionalEnrollment;
use App\Modules\People\Services\InvitationResolver;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\CurrentSchool;

/** A guardian says no. Nothing about any child ever existed, and the contact is erased. */
final class DeclineInvitation
{
    public function __construct(private readonly InvitationResolver $invitations, private readonly AuditLogger $audit, private readonly CurrentSchool $current) {}

    public function handle(string $token): bool
    {
        $invitation = $this->invitations->findOpen($token);
        if ($invitation === null) {
            return false;
        }

        $this->current->runAs($invitation->school_id, function () use ($invitation): void {
            $invitation->forceFill([
                'status' => ProvisionalEnrollment::STATUS_DECLINED,
                'closed_at' => now(),
                'guardian_email' => '[removed]',
                'guardian_email_hash' => hash('sha256', $invitation->public_id),
            ])->save();

            $this->audit->record('provisional_enrollment.declined', $invitation, schoolId: $invitation->school_id);
        });

        return true;
    }
}
