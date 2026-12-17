<?php

declare(strict_types=1);

namespace App\Support\Notifications;

use Illuminate\Notifications\Notification;

/**
 * One in-app notification: a `kind` code plus a few short parameters (ids, a class or item name). The words are
 * NOT stored: the portal turns kind + params into text in the viewer's language when it shows the list.
 */
final class InAppNotification extends Notification
{
    /** @param  array<string, string>  $params */
    public function __construct(private readonly string $kind, private readonly array $params) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array{kind: string, params: array<string, string>} */
    public function toDatabase(object $notifiable): array
    {
        return ['kind' => $this->kind, 'params' => $this->params];
    }
}
