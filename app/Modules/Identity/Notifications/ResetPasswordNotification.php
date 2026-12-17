<?php

declare(strict_types=1);

namespace App\Modules\Identity\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Lang;

/**
 * Password-reset email: translated into the user's interface language, sent from the queue so a slow or
 * failing mail server never blocks or breaks the request, and ENCRYPTED in the queue because the payload
 * holds a live reset link. It says nothing about the account beyond the address it is sent to.
 */
final class ResetPasswordNotification extends ResetPassword implements ShouldBeEncrypted, ShouldQueue
{
    public int $tries = 5;

    /** @return list<int> */
    public function backoff(): array
    {
        return [60, 300, 900, 1800];
    }

    protected function buildMailMessage($url): MailMessage
    {
        $minutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject(Lang::get('auth.reset_mail.subject'))
            ->greeting(Lang::get('auth.reset_mail.greeting'))
            ->line(Lang::get('auth.reset_mail.intro'))
            ->action(Lang::get('auth.reset_mail.action'), $url)
            ->line(Lang::get('auth.reset_mail.expires', ['count' => $minutes]))
            ->line(Lang::get('auth.reset_mail.ignore'));
    }
}
