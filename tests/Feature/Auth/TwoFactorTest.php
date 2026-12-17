<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;
use App\Modules\Portal\Livewire\SecurityPage;
use App\Support\Audit\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\Support\BuildsCurriculum;
use Tests\TestCase;

final class TwoFactorTest extends TestCase
{
    use BuildsCurriculum, RefreshDatabase;

    private function enforce(bool $on = true): void
    {
        config(['akabago.two_factor.enforce' => $on]);
    }

    private function password(): string
    {
        return 'password-for-tests-only';
    }

    /** A code for the current 30-second step, or a later one (a code can never be used twice or after a newer one). */
    private function otp(User $user, int $stepsAhead = 0): string
    {
        $engine = app(Google2FA::class);

        return $engine->oathTotp(decrypt((string) $user->fresh()->two_factor_secret), $engine->getTimestamp() + $stepsAhead);
    }

    /** Sets the app up for a user through the real page. */
    private function enrol(User $user): void
    {
        Livewire::actingAs($user)->test(SecurityPage::class)->set('current_password', $this->password())->call('enable');
        Livewire::actingAs($user)->test(SecurityPage::class)->set('code', $this->otp($user))->call('confirm')->assertHasNoErrors();
    }

    public function test_staff_without_an_authenticator_can_only_reach_the_setup_page(): void
    {
        $this->enforce();
        $staff = $this->roleUser(PlatformRole::ContentAdmin);

        $this->actingAs($staff)->get('/app')->assertRedirect(route('security'));
        $this->actingAs($staff)->get('/app/content')->assertRedirect(route('security'));
        $this->actingAs($staff)->getJson('/app/content')->assertForbidden();
        $this->actingAs($staff)->get('/app/security')->assertOk()->assertSee('needs an authenticator app');
        $this->actingAs($staff)->post('/logout')->assertRedirect();
    }

    public function test_the_setup_page_can_talk_to_livewire_while_everything_else_stays_closed(): void
    {
        $this->enforce();
        $staff = $this->roleUser(PlatformRole::ContentAdmin);

        // An empty payload is rejected by Livewire itself, but it must get that far (our gate must not answer first).
        $response = $this->actingAs($staff)->postJson(route('default-livewire.update'), []);
        $this->assertStringNotContainsString('Two-factor authentication is required', (string) $response->getContent());

        $this->actingAs($staff)->postJson('/learn/attempts', [])->assertForbidden();
    }

    public function test_ordinary_guardians_and_a_switched_off_setting_do_not_block_anyone(): void
    {
        $this->enforce();
        $this->actingAs(User::factory()->create())->get('/app')->assertOk();

        $this->enforce(false);
        $this->actingAs($this->roleUser(PlatformRole::ContentAdmin))->get('/app')->assertOk();
    }

    public function test_setup_needs_the_password_and_a_correct_code_before_it_counts(): void
    {
        $this->enforce();
        $staff = $this->roleUser(PlatformRole::ContentAdmin);

        Livewire::actingAs($staff)->test(SecurityPage::class)->set('current_password', 'wrong')->call('enable')->assertHasErrors(['current_password']);
        $this->assertNull($staff->fresh()->two_factor_secret);

        Livewire::actingAs($staff)->test(SecurityPage::class)->set('current_password', $this->password())->call('enable')->assertSee('<svg', false)->assertSee('6-digit code');
        $this->assertNull($staff->fresh()->two_factor_confirmed_at, 'Not on until a real code is proven.');

        Livewire::actingAs($staff)->test(SecurityPage::class)->set('code', '000000')->call('confirm')->assertHasErrors(['code']);
        $this->actingAs($staff)->get('/app')->assertRedirect(route('security'));

        Livewire::actingAs($staff)->test(SecurityPage::class)->set('code', $this->otp($staff))->call('confirm')->assertHasNoErrors();
        $this->actingAs($staff->fresh())->get('/app')->assertOk();
    }

    public function test_recovery_codes_are_shown_only_when_made(): void
    {
        $user = User::factory()->create();
        $this->enrol($user);

        $page = Livewire::actingAs($user->fresh())->test(SecurityPage::class);
        $this->assertCount(0, $page->viewData('codes'), 'A fresh visit must not show the codes again.');

        $page->set('current_password', $this->password())->call('regenerate');
        $this->assertCount(8, $page->viewData('codes'));
    }

    public function test_signing_in_needs_the_code_and_a_wrong_code_gets_nowhere(): void
    {
        $user = User::factory()->create();
        $this->enrol($user);
        $this->app['auth']->guard('web')->logout();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => $this->password()])->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
        $this->get('/app')->assertRedirect('/login');

        $this->post(route('two-factor.login.store'), ['code' => '000000'])->assertSessionHasErrors();
        $this->assertGuest();

        $this->post(route('two-factor.login.store'), ['code' => $this->otp($user, 1)])->assertRedirect('/app');
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_recovery_code_signs_in_once_only(): void
    {
        $user = User::factory()->create();
        $this->enrol($user);
        $code = $user->fresh()->recoveryCodes()[0];
        $this->app['auth']->guard('web')->logout();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => $this->password()]);
        $this->post(route('two-factor.login.store'), ['recovery_code' => $code])->assertRedirect('/app');
        $this->app['auth']->guard('web')->logout();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => $this->password()]);
        $this->post(route('two-factor.login.store'), ['recovery_code' => $code])->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_required_staff_cannot_switch_it_off_but_others_can(): void
    {
        $this->enforce();
        $staff = $this->roleUser(PlatformRole::ContentAdmin);
        $this->enrol($staff);
        Livewire::actingAs($staff->fresh())->test(SecurityPage::class)->set('current_password', $this->password())->call('disable')->assertHasErrors(['current_password']);
        $this->assertNotNull($staff->fresh()->two_factor_confirmed_at);

        $parent = User::factory()->create();
        $this->enrol($parent);
        Livewire::actingAs($parent->fresh())->test(SecurityPage::class)->set('current_password', $this->password())->call('disable')->assertHasNoErrors();
        $this->assertNull($parent->fresh()->two_factor_secret);
    }

    public function test_the_code_check_is_throttled(): void
    {
        $user = User::factory()->create();
        Livewire::actingAs($user)->test(SecurityPage::class)->set('current_password', $this->password())->call('enable');

        $page = Livewire::actingAs($user)->test(SecurityPage::class);
        foreach (range(1, 5) as $_) {
            $page->set('code', '000000')->call('confirm');
        }
        $page->set('code', $this->otp($user))->call('confirm')->assertHasErrors(['code']);
        $this->assertNull($user->fresh()->two_factor_confirmed_at);
    }

    public function test_the_reset_command_clears_the_authenticator_signs_out_and_is_audited(): void
    {
        $user = User::factory()->create();
        $this->enrol($user);
        config(['session.driver' => 'database']);
        $before = $user->fresh()->remember_token;
        DB::table('sessions')->insert(['id' => 's1', 'user_id' => $user->id, 'ip_address' => null, 'user_agent' => null, 'payload' => '', 'last_activity' => time()]);

        $this->artisan('akabago:reset-two-factor', ['email' => strtoupper($user->email), '--reason' => 'lost-device', '--force' => true])->assertSuccessful();

        $fresh = $user->fresh();
        $this->assertNull($fresh->two_factor_secret);
        $this->assertNull($fresh->two_factor_recovery_codes);
        $this->assertNull($fresh->two_factor_confirmed_at);
        $this->assertNotSame($before, $fresh->remember_token);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());
        $log = AuditLog::query()->where('action', 'two_factor.reset')->firstOrFail();
        $this->assertSame('console', $log->actor_role);
        $this->assertStringNotContainsString($user->email, json_encode($log->changes, JSON_THROW_ON_ERROR));
    }

    public function test_the_reset_command_needs_a_valid_reason_and_a_real_account(): void
    {
        $user = User::factory()->create();
        $this->enrol($user);

        $this->artisan('akabago:reset-two-factor', ['email' => $user->email, '--force' => true])->assertExitCode(2);
        $this->artisan('akabago:reset-two-factor', ['email' => $user->email, '--reason' => 'Jane Doe lost it', '--force' => true])->assertExitCode(2);
        $this->artisan('akabago:reset-two-factor', ['email' => 'nobody@example.test', '--reason' => 'lost-device', '--force' => true])->assertFailed();
        $this->assertNotNull($user->fresh()->two_factor_secret, 'Nothing is cleared without a valid request.');
    }
}
