<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Notifications\ResetPasswordNotification;
use App\Modules\People\Notifications\GuardianEnrolmentInvitation;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Real email delivery: queued, encrypted, translated, branded, and verifiable by an operator. */
final class EmailDeliveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_emails_are_queued_and_encrypted_because_they_carry_one_time_links(): void
    {
        foreach ([ResetPasswordNotification::class, GuardianEnrolmentInvitation::class] as $class) {
            $interfaces = (array) class_implements($class);
            $this->assertContains(ShouldQueue::class, $interfaces, "{$class} must be queued");
            $this->assertContains(ShouldBeEncrypted::class, $interfaces, "{$class} must be encrypted in the queue");
        }
    }

    public function test_requesting_a_reset_sends_the_queued_notification_to_that_user_only(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors();

        Notification::assertSentTo($user, ResetPasswordNotification::class);
        Notification::assertNotSentTo($other, ResetPasswordNotification::class);
    }

    public function test_an_unknown_address_gets_the_same_response_and_no_email(): void
    {
        Notification::fake();
        $known = $this->post('/forgot-password', ['email' => User::factory()->create()->email]);
        $knownStatus = session('status');
        Notification::assertSentTimes(ResetPasswordNotification::class, 1);

        $unknown = $this->post('/forgot-password', ['email' => 'nobody@example.test']);

        $this->assertSame($known->getStatusCode(), $unknown->getStatusCode());
        $this->assertNotNull($knownStatus);
        $unknownMessage = session('status') ?? session('errors.default.messages.email.0');
        $this->assertSame($knownStatus, $unknownMessage, 'Same wording for known and unknown addresses: no account enumeration.');
        Notification::assertSentTimes(ResetPasswordNotification::class, 1);
    }

    public function test_the_reset_email_is_in_the_users_language_and_has_a_working_link(): void
    {
        $en = User::factory()->create(['locale' => 'en']);
        $rw = User::factory()->create(['locale' => 'rw']);

        $render = fn (User $u): string => (string) $this->renderedReset($u);
        $enHtml = $render($en);
        $rwHtml = $render($rw);

        $this->assertStringContainsString('We received a request to reset the password', $enHtml);
        $this->assertStringContainsString('Choose a new password', $enHtml);
        $this->assertStringContainsString('Twakiriye ubusabe bwo gusubiramo ijambobanga', $rwHtml);
        $this->assertStringContainsString('Hitamo ijambobanga rishya', $rwHtml);
        $this->assertStringContainsString('Uburenganzira bwose burabitswe', $rwHtml, 'Footer is translated too.');
        $this->assertStringNotContainsString('Choose a new password', $rwHtml);
        $this->assertStringContainsString('/reset-password/', $enHtml);
        $this->assertStringNotContainsString('Laravel', $enHtml);
    }

    public function test_the_preferred_locale_ignores_unsupported_values(): void
    {
        $this->assertSame('rw', User::factory()->make(['locale' => 'rw'])->preferredLocale());
        $this->assertNull(User::factory()->make(['locale' => 'fr'])->preferredLocale());
        $this->assertNull(User::factory()->make(['locale' => null])->preferredLocale());
    }

    public function test_mail_test_command_refuses_log_mailer_in_production_and_bad_addresses(): void
    {
        config(['mail.default' => 'log']);
        $this->artisan('akabago:mail-test', ['to' => 'not-an-email'])->assertExitCode(2);

        $this->app['env'] = 'production';
        $this->artisan('akabago:mail-test', ['to' => 'ops@example.test'])->assertExitCode(1);
    }

    public function test_mail_test_command_refuses_the_placeholder_sender_and_sends_with_a_real_one(): void
    {
        config(['mail.default' => 'array', 'mail.mailers.array' => ['transport' => 'array']]);
        // array = nothing delivered: treated like log
        $this->artisan('akabago:mail-test', ['to' => 'ops@example.test'])->assertExitCode(0);

        config(['mail.default' => 'smtp', 'mail.mailers.smtp' => ['transport' => 'array'], 'mail.from.address' => 'hello@example.invalid']);
        $this->artisan('akabago:mail-test', ['to' => 'ops@example.test'])->assertExitCode(1);

        Mail::swap(app('mail.manager'));
        config(['mail.from.address' => 'hello@akabago.test']);
        $this->artisan('akabago:mail-test', ['to' => 'ops@example.test'])->assertExitCode(0);

        /** @var ArrayTransport $transport */
        $transport = Mail::mailer('smtp')->getSymfonyTransport();
        $this->assertCount(1, $transport->messages());
        $this->assertStringContainsString('AkabaGO email delivery test', $transport->messages()[0]->getOriginalMessage()->getSubject() ?? '');
    }

    public function test_failed_jobs_are_pruned_on_a_schedule(): void
    {
        $commands = collect(app(Schedule::class)->events())->pluck('command')->implode(' ');
        $this->assertStringContainsString('queue:prune-failed', $commands);
    }

    private function renderedReset(User $user): string
    {
        $notification = new ResetPasswordNotification('token-value');

        $before = app()->getLocale();
        app()->setLocale((string) $user->preferredLocale());

        try {
            return (string) $notification->toMail($user)->render();
        } finally {
            app()->setLocale($before);
        }
    }
}
