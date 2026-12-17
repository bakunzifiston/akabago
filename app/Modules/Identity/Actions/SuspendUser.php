<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\UserAdministration;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Suspends an account: it cannot sign in, and every existing session ends. Nothing is deleted. */
final class SuspendUser
{
    public function __construct(private readonly UserAdministration $rules, private readonly AuditLogger $audit) {}

    public function handle(User $actor, User $target, string $reason): void
    {
        $this->rules->authorize($actor, $target);
        $this->rules->requireReason($reason);

        if ($this->rules->isLastActiveSuperAdmin($target)) {
            throw ValidationException::withMessages(['user' => __('portal.users.last_super_admin')]);
        }

        if (! $target->isActive()) {
            return;
        }

        DB::transaction(function () use ($actor, $target, $reason): void {
            $target->forceFill(['status' => User::STATUS_SUSPENDED])->save();
            $this->rules->endAllSessions($target);
            $this->audit->record('user.suspended', $target, actorUserId: $actor->id, actorRole: 'platform', changes: ['user_id' => $target->id, 'reason' => $reason]);
        });
    }
}
