<?php

declare(strict_types=1);

namespace App\Modules\People\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email inviting another adult to help look after a child. It names the person who invited them and gives a
 * private link. It never names the child. Queued and encrypted: the payload holds a live one-time link.
 */
final class CaregiverInvitationMail extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(private readonly string $inviterName, private readonly string $url, private readonly string $language, private readonly int $validDays) {}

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
        return (new MailMessage)
            ->subject(__('people.caregivers.mail.subject', ['name' => $this->inviterName], $this->language))
            ->greeting(__('people.caregivers.mail.greeting', [], $this->language))
            ->line(__('people.caregivers.mail.intro', ['name' => $this->inviterName], $this->language))
            ->line(__('people.caregivers.mail.limited', [], $this->language))
            ->action(__('people.caregivers.mail.action', [], $this->language), $this->url)
            ->line(__('people.caregivers.mail.expires', ['days' => $this->validDays], $this->language))
            ->line(__('people.caregivers.mail.ignore', [], $this->language));
    }
}
