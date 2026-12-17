<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\UserAdministration;
use App\Support\Audit\AuditLogger;

/** Lifts a suspension. The person signs in again with their existing password and authenticator. */
final class ReactivateUser
{
    public function __construct(private readonly UserAdministration $rules, private readonly AuditLogger $audit) {}

    public function handle(User $actor, User $target, string $reason): void
    {
        $this->rules->authorize($actor, $target);
        $this->rules->requireReason($reason);

        if ($target->isActive()) {
            return;
        }

        $target->forceFill(['status' => User::STATUS_ACTIVE])->save();
        $this->audit->record('user.reactivated', $target, actorUserId: $actor->id, actorRole: 'platform', changes: ['user_id' => $target->id, 'reason' => $reason]);
    }
}
