<?php

declare(strict_types=1);

namespace App\Modules\Schools\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a new staff member that a school added them. For a NEW account it carries a one-time link to choose a
 * password; for an existing account (added by platform staff) it only says so, with no link. Queued and
 * encrypted in the queue, because the payload can hold a live link. It never mentions any child.
 */
final class StaffInvitation extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(
        private readonly string $schoolName,
        private readonly string $type,
        private readonly ?string $url,
        private readonly string $language,
        private readonly int $validMinutes,
    ) {}

    /** @return list<int> */
    public function backoff(): array
    {
        return [60, 300, 900, 1800];
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $role = __('portal.staff.types.'.$this->type, [], $this->language);

        $mail = (new MailMessage)
            ->subject(__('portal.staff.mail.subject', ['school' => $this->schoolName], $this->language))
            ->greeting(__('portal.staff.mail.greeting', [], $this->language))
            ->line(__('portal.staff.mail.intro', ['school' => $this->schoolName, 'role' => $role], $this->language));

        if ($this->url === null) {
            return $mail->line(__('portal.staff.mail.existing', [], $this->language));
        }

        return $mail
            ->action(__('portal.staff.mail.action', [], $this->language), $this->url)
            ->line(__('portal.staff.mail.expires', ['count' => $this->validMinutes], $this->language))
            ->line(__('portal.staff.mail.two_factor', [], $this->language))
            ->line(__('portal.staff.mail.ignore', [], $this->language));
    }
}
