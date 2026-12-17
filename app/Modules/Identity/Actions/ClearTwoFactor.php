<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\UserAdministration;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Clears a person's authenticator (lost phone) and signs them out everywhere. They must set up a new one at
 * their next sign-in. Used by the console (no actor) and by the platform screen (rules enforced).
 */
final class ClearTwoFactor
{
    public function __construct(private readonly UserAdministration $rules, private readonly AuditLogger $audit) {}

    /** @return bool whether an authenticator was actually cleared */
    public function handle(?User $actor, User $target, string $reason): bool
    {
        if ($actor !== null) {
            $this->rules->authorize($actor, $target);
        }

        if (! UserAdministration::validReason($reason)) {
            throw ValidationException::withMessages(['reason' => __('portal.users.reason_required')]);
        }

        if ($target->two_factor_secret === null) {
            return false;
        }

        DB::transaction(function () use ($actor, $target, $reason): void {
            $target->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
            $this->rules->endAllSessions($target);
            $this->audit->record('two_factor.reset', $target, actorUserId: $actor?->id, actorRole: $actor === null ? 'console' : 'platform', changes: ['user_id' => $target->id, 'reason' => $reason]);
        });

        return true;
    }
}
