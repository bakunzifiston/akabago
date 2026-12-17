<?php

declare(strict_types=1);

namespace App\Modules\People\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\People\Models\CaregiverInvitation;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use App\Support\Audit\AuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

/** Cancelling an invitation, removing a caregiver, and a caregiver leaving by themselves. Never touches a primary guardian. */
final class ManageCaregivers
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function cancelInvitation(User $actor, Learner $learner, string $invitationPublicId): void
    {
        Gate::forUser($actor)->authorize('manageCaregivers', $learner);

        $invitation = CaregiverInvitation::query()->where('learner_id', $learner->id)->where('public_id', $invitationPublicId)
            ->where('status', CaregiverInvitation::STATUS_INVITED)->firstOrFail();
        $invitation->close(CaregiverInvitation::STATUS_CANCELLED);

        $this->audit->record('caregiver.invitation_cancelled', $invitation, actorUserId: $actor->id, learnerId: $learner->id);
    }

    /** A guardian with permission removes another (non-primary) adult. */
    public function remove(User $actor, Learner $learner, int $guardianshipId): void
    {
        Gate::forUser($actor)->authorize('manageCaregivers', $learner);

        $target = Guardianship::query()->where('learner_id', $learner->id)->where('status', Guardianship::STATUS_ACTIVE)->findOrFail($guardianshipId);

        if ($target->is_primary || $target->user_id === $actor->id) {
            throw new AuthorizationException;
        }

        $this->revoke($target, $actor, 'removed');
    }

    /** An adult stops helping with this child. A primary guardian cannot leave this way (they can delete or withdraw instead). */
    public function leave(User $user, Learner $learner): void
    {
        $own = Guardianship::query()->where('learner_id', $learner->id)->where('user_id', $user->id)->where('status', Guardianship::STATUS_ACTIVE)->firstOrFail();

        if ($own->is_primary) {
            throw new AuthorizationException;
        }

        $this->revoke($own, $user, 'left');
    }

    private function revoke(Guardianship $target, User $actor, string $how): void
    {
        $target->forceFill(['status' => Guardianship::STATUS_REVOKED, 'revoked_at' => now()])->save();
        $this->audit->record('caregiver.'.$how, $target, actorUserId: $actor->id, learnerId: $target->learner_id, changes: ['relationship' => $target->relationship->value]);
    }
}
