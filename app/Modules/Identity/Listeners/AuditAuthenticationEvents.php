<?php

declare(strict_types=1);

namespace App\Modules\Identity\Listeners;

use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Events\Dispatcher;

/** Writes security-relevant authentication events to the audit trail and records last login. */
final class AuditAuthenticationEvents
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(Login::class, [self::class, 'onLogin']);
        $events->listen(Logout::class, [self::class, 'onLogout']);
        $events->listen(Failed::class, [self::class, 'onFailed']);
        $events->listen(PasswordReset::class, [self::class, 'onPasswordReset']);
    }

    public function onLogin(Login $event): void
    {
        $user = $event->user;

        if ($user instanceof User) {
            $user->forceFill(['last_login_at' => now()])->saveQuietly();
        }

        $this->audit->record('auth.login', null, actorUserId: (int) $user->getAuthIdentifier());
    }

    public function onLogout(Logout $event): void
    {
        if ($event->user !== null) {
            $this->audit->record('auth.logout', null, actorUserId: (int) $event->user->getAuthIdentifier());
        }
    }

    public function onFailed(Failed $event): void
    {
        // Never store the password. The email is stored only as a keyed hash, so the log can show
        // repeated attempts against one account without becoming a list of addresses.
        $email = (string) ($event->credentials['email'] ?? '');

        $this->audit->record(
            'auth.login_failed',
            null,
            actorUserId: $event->user?->getAuthIdentifier() !== null ? (int) $event->user->getAuthIdentifier() : null,
            changes: ['email_hash' => hash_hmac('sha256', mb_strtolower($email), (string) config('app.key'))],
        );
    }

    public function onPasswordReset(PasswordReset $event): void
    {
        $this->audit->record('auth.password_reset', null, actorUserId: (int) $event->user->getAuthIdentifier());
    }
}
