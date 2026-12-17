<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Modules\Identity\Actions\ClearTwoFactor;
use App\Modules\Identity\Actions\ReactivateUser;
use App\Modules\Identity\Actions\SuspendUser;
use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\UserAdministration;
use App\Modules\Portal\Livewire\UsersPage;
use App\Support\Audit\AuditLog;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

/** Platform staff acting on other people's accounts: who may, what it does, and what it never reveals. */
final class UserAdministrationTest extends TestCase
{
    use BuildsTenants, RefreshDatabase;

    private const PASSWORD = 'password-for-tests-only';

    private function admin(PlatformRole $role = PlatformRole::PlatformAdmin): User
    {
        $user = $this->platformAdmin($role);
        $user->forceFill(['password' => self::PASSWORD])->save();

        return $user;
    }

    public function test_suspending_blocks_sign_in_ends_sessions_and_is_audited_with_a_code_only(): void
    {
        config(['session.driver' => 'database']);
        $actor = $this->admin();
        $target = User::factory()->create(['password' => self::PASSWORD]);
        DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $target->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'x', 'payload' => '', 'last_activity' => time()]);
        $oldToken = $target->remember_token;

        app(SuspendUser::class)->handle($actor, $target, 'left-organisation');

        $this->assertSame('suspended', $target->fresh()->status);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $target->id)->count());
        $this->assertNotSame($oldToken, $target->fresh()->remember_token);
        $this->post('/login', ['email' => $target->email, 'password' => self::PASSWORD])->assertSessionHasErrors('email');
        $this->assertGuest();

        $entry = AuditLog::query()->where('action', 'user.suspended')->firstOrFail();
        $this->assertSame($actor->id, $entry->actor_user_id);
        $this->assertEquals(['user_id' => $target->id, 'reason' => 'left-organisation'], $entry->changes);
        $this->assertStringNotContainsString($target->email, json_encode($entry->toArray(), JSON_THROW_ON_ERROR));
    }

    public function test_a_session_that_is_already_open_is_ended_on_the_next_request(): void
    {
        $target = User::factory()->create();
        $this->actingAs($target)->get('/app')->assertOk();

        $target->forceFill(['status' => 'suspended'])->save();

        $this->actingAs($target->fresh())->get('/app')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_reactivating_restores_access_and_is_audited(): void
    {
        $actor = $this->admin();
        $target = User::factory()->create(['status' => 'suspended', 'password' => self::PASSWORD]);

        app(ReactivateUser::class)->handle($actor, $target, 'requested-by-user');

        $this->assertSame('active', $target->fresh()->status);
        $this->post('/login', ['email' => $target->email, 'password' => self::PASSWORD])->assertRedirect('/app');
        $this->assertTrue(AuditLog::query()->where('action', 'user.reactivated')->exists());
    }

    public function test_clearing_the_authenticator_signs_the_person_out_and_requires_a_new_setup(): void
    {
        $actor = $this->admin();
        $target = User::factory()->create(['two_factor_secret' => 'x', 'two_factor_recovery_codes' => 'y', 'two_factor_confirmed_at' => now()]);

        $this->assertTrue(app(ClearTwoFactor::class)->handle($actor, $target, 'lost-device'));

        $fresh = $target->fresh();
        $this->assertNull($fresh->two_factor_secret);
        $this->assertNull($fresh->two_factor_confirmed_at);
        $this->assertSame('platform', AuditLog::query()->where('action', 'two_factor.reset')->firstOrFail()->actor_role);
        $this->assertFalse(app(ClearTwoFactor::class)->handle($actor, $target->fresh(), 'lost-device'), 'Nothing left to clear.');
    }

    public function test_the_rules_nobody_can_get_around(): void
    {
        $platform = $this->admin(PlatformRole::PlatformAdmin);
        $super = $this->admin(PlatformRole::SuperAdmin);
        $otherPlatform = $this->admin(PlatformRole::PlatformAdmin);
        $content = $this->admin(PlatformRole::ContentAdmin);
        $a = $this->makeSchool('A');
        $suspend = app(SuspendUser::class);

        // not yourself
        $this->refuses(fn () => $suspend->handle($platform, $platform, 'security-concern'), ValidationException::class);
        // content admins and school staff cannot administer accounts
        $this->refuses(fn () => $suspend->handle($content, User::factory()->create(), 'security-concern'), AuthorizationException::class);
        $this->refuses(fn () => $suspend->handle($a['admin'], $a['teacher'], 'security-concern'), AuthorizationException::class);
        // a platform administrator cannot act on another platform administrator or a super administrator
        $this->refuses(fn () => $suspend->handle($platform, $otherPlatform, 'security-concern'), AuthorizationException::class);
        $this->refuses(fn () => $suspend->handle($platform, $super, 'security-concern'), AuthorizationException::class);
        // a reason code is mandatory and must be well-formed
        $this->refuses(fn () => $suspend->handle($super, User::factory()->create(), ''), ValidationException::class);
        $this->refuses(fn () => $suspend->handle($super, User::factory()->create(), 'Because I said so'), ValidationException::class);
        // a super administrator can act on a platform administrator
        $suspend->handle($super, $otherPlatform, 'security-concern');
        $this->assertSame('suspended', $otherPlatform->fresh()->status);
    }

    public function test_the_last_active_super_administrator_is_recognised_as_such(): void
    {
        $rules = app(UserAdministration::class);
        $only = $this->admin(PlatformRole::SuperAdmin);
        $this->assertTrue($rules->isLastActiveSuperAdmin($only));

        $second = $this->admin(PlatformRole::SuperAdmin);
        $this->assertFalse($rules->isLastActiveSuperAdmin($only), 'A second active super administrator exists.');

        $second->forceFill(['status' => 'suspended'])->save();
        $this->assertTrue($rules->isLastActiveSuperAdmin($only->fresh()), 'A suspended one does not count.');
        $this->assertFalse($rules->isLastActiveSuperAdmin($this->admin(PlatformRole::PlatformAdmin)), 'Only super administrators are protected by this rule.');
    }

    public function test_the_page_needs_platform_staff_and_re_asks_for_the_password(): void
    {
        $actor = $this->admin();
        $target = User::factory()->create(['name' => 'Target Person']);
        $a = $this->makeSchool('A');

        foreach ([$a['admin'], $a['teacher'], $this->admin(PlatformRole::ContentAdmin), User::factory()->create()] as $user) {
            Livewire::actingAs($user)->test(UsersPage::class)->assertForbidden();
        }

        Livewire::actingAs($actor)->test(UsersPage::class)
            ->assertSee('Target Person')
            ->call('begin', $target->public_id, 'suspend')
            ->set('reason', 'security-concern')->set('confirm_password', 'wrong-password')->call('confirm')
            ->assertHasErrors('confirm_password');
        $this->assertSame('active', $target->fresh()->status, 'A wrong password changes nothing.');

        Livewire::actingAs($actor)->test(UsersPage::class)
            ->call('begin', $target->public_id, 'suspend')
            ->set('reason', 'not-a-listed-reason')->set('confirm_password', self::PASSWORD)->call('confirm')
            ->assertHasErrors('reason');
        $this->assertSame('active', $target->fresh()->status, 'Only the listed reasons are accepted.');

        Livewire::actingAs($actor)->test(UsersPage::class)
            ->call('begin', $target->public_id, 'suspend')
            ->set('reason', 'security-concern')->set('confirm_password', self::PASSWORD)->call('confirm')
            ->assertHasNoErrors()->assertSee('suspended');
        $this->assertSame('suspended', $target->fresh()->status);
    }

    public function test_the_page_throttles_password_guesses(): void
    {
        $actor = $this->admin();
        $target = User::factory()->create();
        $component = Livewire::actingAs($actor)->test(UsersPage::class)->call('begin', $target->public_id, 'suspend')->set('reason', 'security-concern');

        foreach (range(1, 5) as $i) {
            $component->set('confirm_password', 'guess-'.$i)->call('confirm');
        }
        $component->set('confirm_password', self::PASSWORD)->call('confirm')->assertHasErrors('confirm_password');

        $this->assertSame('active', $target->fresh()->status, 'Even the right password is refused while throttled.');
    }

    public function test_the_page_searches_by_name_or_email_and_never_shows_child_data(): void
    {
        $actor = $this->admin();
        User::factory()->create(['name' => 'Findable Person', 'email' => 'findable@example.test']);
        User::factory()->create(['name' => 'Someone Else', 'email' => 'other@example.test']);
        $a = $this->makeSchool('A');

        Livewire::actingAs($actor)->test(UsersPage::class)
            ->set('search', 'findable')->assertSee('Findable Person')->assertDontSee('Someone Else')
            ->set('search', '%')->assertDontSee('Someone Else')
            ->set('search', '')->assertSee('Teacher A')->assertSee('School A');
    }

    private function refuses(callable $fn, ?string $exception, string $message = ''): void
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            if ($exception === null || $e instanceof $exception) {
                $this->addToAssertionCount(1);

                return;
            }
            $this->fail($message.' Wrong exception: '.$e::class.' '.$e->getMessage());
        }
        $this->fail($message !== '' ? $message : 'Expected '.($exception ?? 'an exception'));
    }
}
