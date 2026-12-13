<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_administrator_and_prints_a_one_time_link_not_a_password(): void
    {
        $this->artisan('akabago:create-admin', ['email' => 'Admin@Example.Test', '--name' => 'Test Admin'])
            ->expectsOutputToContain('/reset-password/')
            ->assertSuccessful();

        $user = User::query()->where('email', 'admin@example.test')->firstOrFail();
        $this->assertTrue($user->hasPlatformRole(PlatformRole::SuperAdmin));
        $this->assertTrue($user->isPlatformStaff());
        $this->assertNotNull($user->email_verified_at);
        $this->assertContains('platform_role.granted', AuditLog::query()->pluck('action')->all());
    }

    public function test_a_random_password_is_set_so_the_account_cannot_be_used_until_the_link_is_followed(): void
    {
        $this->artisan('akabago:create-admin', ['email' => 'a@example.test', '--name' => 'A'])->assertSuccessful();

        $this->post('/login', ['email' => 'a@example.test', 'password' => ''])->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_it_rejects_unknown_roles_bad_emails_and_missing_names(): void
    {
        $this->artisan('akabago:create-admin', ['email' => 'a@example.test', '--name' => 'A', '--role' => 'god'])->assertExitCode(2);
        $this->artisan('akabago:create-admin', ['email' => 'not-an-email', '--name' => 'A'])->assertExitCode(2);
        $this->artisan('akabago:create-admin', ['email' => 'new@example.test'])->assertExitCode(2);
        $this->assertSame(0, User::query()->count());
    }

    public function test_it_is_idempotent_and_can_grant_a_second_role(): void
    {
        $this->artisan('akabago:create-admin', ['email' => 'a@example.test', '--name' => 'A'])->assertSuccessful();
        $this->artisan('akabago:create-admin', ['email' => 'a@example.test', '--role' => 'content_admin'])->assertSuccessful();

        $user = User::query()->where('email', 'a@example.test')->firstOrFail();
        $this->assertSame(1, User::query()->count());
        $this->assertTrue($user->hasPlatformRole(PlatformRole::SuperAdmin));
        $this->assertTrue($user->hasPlatformRole(PlatformRole::ContentAdmin));
        $this->assertFalse($user->hasPlatformRole(PlatformRole::PlatformAdmin));
    }
}
