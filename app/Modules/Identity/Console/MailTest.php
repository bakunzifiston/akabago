<?php

declare(strict_types=1);

namespace App\Modules\Identity\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * Sends one plain test email so an operator can prove real delivery works before relying on it for
 * invitations and password resets. Contains no user or child data. Prints the mailer but never credentials.
 */
final class MailTest extends Command
{
    protected $signature = 'akabago:mail-test {to : The address to send the test email to}';

    protected $description = 'Send a test email through the configured mailer and report whether it was accepted';

    public function handle(): int
    {
        $to = (string) $this->argument('to');

        if (Validator::make(['to' => $to], ['to' => ['required', 'email:rfc']])->fails()) {
            $this->error('That is not a valid email address.');

            return self::INVALID;
        }

        $mailer = (string) config('mail.default');
        $this->line("Mailer: {$mailer}");

        if (in_array($mailer, ['log', 'array'], true)) {
            $this->warn(
                "MAIL_MAILER={$mailer} does not deliver anything: messages are only written to the log or discarded. ".
                'Set a real mailer (for example smtp) before inviting real guardians.',
            );

            return $this->laravel->environment('production') ? self::FAILURE : self::SUCCESS;
        }

        if (config('mail.from.address') === 'hello@example.invalid') {
            $this->error('MAIL_FROM_ADDRESS is still the placeholder. Set a sender address on a domain you control (with SPF and DKIM).');

            return self::FAILURE;
        }

        try {
            Mail::raw(
                "This is a test message from AkabaGO ({$this->laravel->environment()}). If you can read it, email delivery works.",
                fn ($message) => $message->to($to)->subject('AkabaGO email delivery test'),
            );
        } catch (Throwable $e) {
            $this->error('The mail server rejected or could not receive the message: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("Accepted by the mail server for {$to}. Check that it arrives and is not in spam.");

        return self::SUCCESS;
    }
}
