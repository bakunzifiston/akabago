<?php

declare(strict_types=1);

namespace App\Modules\People\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email inviting a guardian to enrol their child. It contains the school and class name and a private
 * link. It cannot mention the child, because no information about the child exists yet.
 *
 * Sent from the queue (a mail outage must not break the school's action) and ENCRYPTED in the queue, because
 * the payload holds a live one-time link.
 */
final class GuardianEnrolmentInvitation extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @return list<int> */
    public function backoff(): array
    {
        return [60, 300, 900, 1800];
    }

    public function __construct(
        private readonly string $schoolName,
        private readonly string $className,
        private readonly string $url,
        private readonly string $language,
        private readonly int $validDays,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('people.invitation_mail.subject', ['school' => $this->schoolName], $this->language))
            ->greeting(__('people.invitation_mail.greeting', [], $this->language))
            ->line(__('people.invitation_mail.intro', ['school' => $this->schoolName, 'class' => $this->className], $this->language))
            ->action(__('people.invitation_mail.action', [], $this->language), $this->url)
            ->line(__('people.invitation_mail.expires', ['days' => $this->validDays], $this->language))
            ->line(__('people.invitation_mail.ignore', [], $this->language));
    }
}
