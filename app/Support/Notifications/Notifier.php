<?php

declare(strict_types=1);

namespace App\Support\Notifications;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * The only way a module raises an in-app notification.
 *
 *  - `kind` must be one of {@see KINDS}: a typo cannot create an unreadable notification.
 *  - Parameters are short plain strings (ids, class or item names). Nothing about a child may be passed: the
 *    callers send counts and class names, never learner names.
 *  - A notification must never break the action that caused it, so failures are reported and swallowed.
 */
final class Notifier
{
    public const KINDS = [
        'content.review_requested',
        'content.approved',
        'content.returned',
        'class.teacher_assigned',
        'school.guardian_enrolled',
        'guardian.caregiver_accepted',
    ];

    /**
     * @param  iterable<Model>  $recipients
     * @param  array<string, string>  $params
     */
    public function send(iterable $recipients, string $kind, array $params = []): void
    {
        if (! in_array($kind, self::KINDS, true)) {
            report(new \InvalidArgumentException("Unknown notification kind: {$kind}"));

            return;
        }

        $clean = [];
        foreach ($params as $key => $value) {
            $clean[(string) $key] = mb_substr((string) $value, 0, 200);
        }

        $unique = [];
        foreach ($recipients as $user) {
            $unique[$user->getKey()] = $user;
        }

        if ($unique === []) {
            return;
        }

        try {
            Notification::send(array_values($unique), new InAppNotification($kind, $clean));
        } catch (Throwable $e) {
            report($e);
        }
    }
}
