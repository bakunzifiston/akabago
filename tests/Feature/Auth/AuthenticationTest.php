<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Notifications\ResetPasswordNotification;
use App\Support\Audit\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

final class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'password-for-tests-only';

    public function test_the_login_page_renders_in_both_languages(): void
    {
        $this->get('/login', ['Accept-Language' => 'en'])->assertOk()->assertSee('Sign in')->assertSee('<html lang="en"', false);
        $this->flushSession();
        $this->get('/login', ['Accept-Language' => 'rw'])->assertOk()->assertSee('Injira')->assertSee('<html lang="rw"', false);
    }

    public function test_a_user_can_sign_in_and_reach_the_portal(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => self::PASSWORD])->assertRedirect('/app');
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_wrong_password_and_unknown_email_give_the_same_answer(): void
    {
        $user = User::factory()->create();

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'nope-nope-nope'])->assertSessionHasErrors('email');
        $messageForWrongPassword = session('errors')->first('email');

        $this->flushSession();

        $this->from('/login')->post('/login', ['email' => 'nobody@example.test', 'password' => 'nope-nope-nope'])->assertSessionHasErrors('email');
        $messageForUnknownEmail = session('errors')->first('email');

        // Identical wording, so the screen cannot be used to discover which emails have accounts.
        $this->assertNotSame('', $messageForWrongPassword);
        $this->assertSame($messageForWrongPassword, $messageForUnknownEmail);
        $this->assertGuest();
    }

    public function test_a_suspended_user_cannot_sign_in_and_gets_the_same_generic_error(): void
    {
        $user = User::factory()->suspended()->create();

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => self::PASSWORD])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_repeated_failures_are_throttled(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password-'.$i]);
        }

        $this->post('/login', ['email' => $user->email, 'password' => self::PASSWORD])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_a_user_can_sign_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_there_is_no_public_registration(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['name' => 'X', 'email' => 'x@example.test', 'password' => 'aaaaaaaaaaaa', 'password_confirmation' => 'aaaaaaaaaaaa'])->assertNotFound();
    }

    public function test_signed_in_users_are_moved_away_from_the_login_page(): void
    {
        $this->actingAs(User::factory()->create())->get('/login')->assertRedirect('/app');
    }

    public function test_the_portal_requires_authentication(): void
    {
        $this->get('/app')->assertRedirect('/login');
    }

    public function test_sign_in_sign_out_and_failures_are_audited_without_secrets(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-wrong-wrong']);
        $this->post('/login', ['email' => $user->email, 'password' => self::PASSWORD]);
        $this->post('/logout');

        $actions = AuditLog::query()->pluck('action')->all();
        $this->assertContains('auth.login_failed', $actions);
        $this->assertContains('auth.login', $actions);
        $this->assertContains('auth.logout', $actions);

        $dump = json_encode(AuditLog::query()->get()->toArray(), JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('wrong-wrong-wrong', $dump);
        $this->assertStringNotContainsString(self::PASSWORD, $dump);
        $this->assertStringNotContainsString($user->email, $dump, 'Emails must be stored hashed, not in clear.');
    }

    public function test_the_forgot_password_screen_never_reveals_whether_an_account_exists(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $known = $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email]);
        $unknown = $this->from('/forgot-password')->post('/forgot-password', ['email' => 'nobody@example.test']);

        $this->assertSame($known->getStatusCode(), $unknown->getStatusCode());
        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_a_password_can_be_reset_with_a_valid_token_and_must_be_strong(): void
    {
        $user = User::factory()->create();
        $token = Password::broker()->createToken($user);

        $this->from('/reset-password/'.$token)->post('/reset-password', [
            'token' => $token, 'email' => $user->email, 'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->post('/reset-password', [
            'token' => $token, 'email' => $user->email,
            'password' => 'a-long-new-password-1', 'password_confirmation' => 'a-long-new-password-1',
        ])->assertRedirect('/login');

        $this->post('/login', ['email' => $user->email, 'password' => 'a-long-new-password-1'])->assertRedirect('/app');
        $this->assertContains('auth.password_reset', AuditLog::query()->pluck('action')->all());
    }

    public function test_a_saved_language_preference_is_applied_in_the_portal(): void
    {
        $user = User::factory()->withLocale('rw')->create();

        $this->actingAs($user)->get('/app', ['Accept-Language' => 'en'])
            ->assertOk()->assertSee('<html lang="rw"', false)->assertSee('Murakaza neza');
    }

    public function test_choosing_a_language_saves_it_on_the_account_and_only_changes_the_interface(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->from('/app')->get('/language/rw')->assertRedirect('/app');

        $this->assertSame('rw', $user->fresh()->locale);
        $this->assertNull(session('content_locale'));
    }

    public function test_the_language_switch_rejects_unsupported_languages_and_external_redirects(): void
    {
        $this->get('/language/fr')->assertNotFound();

        $this->get('/language/rw', ['Referer' => 'https://evil.example/phish'])->assertRedirect(url('/'));
    }

    public function test_sensitive_attributes_are_never_serialised(): void
    {
        $user = User::factory()->create();
        $array = $user->toArray();

        foreach (['password', 'remember_token', 'pin_hash', 'two_factor_secret', 'two_factor_recovery_codes'] as $hidden) {
            $this->assertArrayNotHasKey($hidden, $array);
        }
    }

    public function test_public_ids_are_ulids_and_used_for_routing(): void
    {
        $user = User::factory()->create();

        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{26}$/', $user->public_id);
        $this->assertSame('public_id', $user->getRouteKeyName());
    }
}
