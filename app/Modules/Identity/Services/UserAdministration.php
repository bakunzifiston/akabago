<?php

declare(strict_types=1);

namespace App\Modules\Identity\Services;

use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The rules for platform staff acting on OTHER people's accounts (suspend, reactivate, clear authenticator).
 * One place, used by the web screen and the console, so the rules cannot drift apart.
 *
 *  - The actor must be an active Super Administrator or Platform Administrator. Content administrators never.
 *  - Nobody acts on their own account here (no self-lock-out, no self-service backdoor).
 *  - Accounts with a Super/Platform Administrator role can only be acted on by a Super Administrator.
 *  - The last active Super Administrator can never be suspended.
 *  - Every action needs a short reason CODE (no names, no free text about people) for the audit log.
 */
final class UserAdministration
{
    public const SUSPEND_REASONS = ['left-organisation', 'security-concern', 'requested-by-user', 'other-documented'];

    public const TWO_FACTOR_REASONS = ['lost-device', 'new-device', 'other-documented'];

    /** Console and tests may pass any well-formed code; the web screen offers only the lists above. */
    public static function validReason(string $reason): bool
    {
        return preg_match('/^[a-z0-9-]{3,40}$/', $reason) === 1;
    }

    public function authorize(User $actor, User $target): void
    {
        if (! $actor->isActive() || ! $actor->hasPlatformRole(PlatformRole::SuperAdmin, PlatformRole::PlatformAdmin)) {
            throw new AuthorizationException;
        }

        if ($actor->is($target)) {
            throw ValidationException::withMessages(['user' => __('portal.users.not_yourself')]);
        }

        if ($target->hasPlatformRole(PlatformRole::SuperAdmin, PlatformRole::PlatformAdmin) && ! $actor->hasPlatformRole(PlatformRole::SuperAdmin)) {
            throw new AuthorizationException;
        }
    }

    public function requireReason(string $reason): void
    {
        if (! self::validReason($reason)) {
            throw ValidationException::withMessages(['reason' => __('portal.users.reason_required')]);
        }
    }

    public function isLastActiveSuperAdmin(User $target): bool
    {
        if (! $target->hasPlatformRole(PlatformRole::SuperAdmin) || ! $target->isActive()) {
            return false;
        }

        return ! User::query()->where('status', User::STATUS_ACTIVE)->whereKeyNot($target->id)
            ->whereHas('platformRoleAssignments', fn ($q) => $q->where('role', PlatformRole::SuperAdmin->value))->exists();
    }

    /** Signs the person out of every device: rotates the remember token and removes stored sessions. */
    public function endAllSessions(User $user): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->save();

        if (config('session.driver') === 'database') {
            DB::table((string) config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }
}
