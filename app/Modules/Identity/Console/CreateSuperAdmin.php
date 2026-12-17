<?php

declare(strict_types=1);

namespace App\Modules\Identity\Console;

use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\PlatformRoleAssignment;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Creates (or promotes) a platform administrator. Console only: this is the one way a Super
 * Administrator comes into existence, there is no web form for it.
 *
 * No password is typed or printed. The command prints a single-use link to choose one.
 */
final class CreateSuperAdmin extends Command
{
    protected $signature = 'akabago:create-admin
        {email : Email address of the administrator}
        {--name= : Display name (required for a new account)}
        {--role=super_admin : super_admin, platform_admin or content_admin}';

    protected $description = 'Create a platform administrator and print a one-time link to set their password';

    public function handle(AuditLogger $audit): int
    {
        $role = PlatformRole::tryFrom((string) $this->option('role'));
        if ($role === null) {
            $this->components->error('Unknown role. Use super_admin, platform_admin or content_admin.');

            return self::INVALID;
        }

        $email = Str::lower(trim((string) $this->argument('email')));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->components->error('That is not a valid email address.');

            return self::INVALID;
        }

        $user = User::withTrashed()->where('email', $email)->first();

        if ($user === null && blank($this->option('name'))) {
            $this->components->error('A new account needs --name.');

            return self::INVALID;
        }

        $user = DB::transaction(function () use ($user, $email, $role, $audit): User {
            $user ??= User::query()->create([
                'name' => (string) $this->option('name'),
                'email' => $email,
                // Random and never shown: the person sets their own through the reset link.
                'password' => Str::random(64),
            ]);
            $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save();

            $assignment = PlatformRoleAssignment::query()->firstOrCreate(
                ['user_id' => $user->id, 'role' => $role->value],
            );

            $audit->record('platform_role.granted', $assignment, actorRole: 'console', changes: ['role' => $role->value, 'user_id' => $user->id]);

            return $user;
        });

        $token = Password::broker()->createToken($user);
        $url = route('password.reset', ['token' => $token, 'email' => $user->email]);

        $this->components->info("{$role->value} ready: {$user->email}");
        $this->line('One-time link to set the password (expires in '.config('auth.passwords.users.expire').' minutes):');
        $this->line($url);
        $this->newLine();
        $this->components->warn('This account must set up an authenticator app at first sign-in (/app/security) before it can use the portal.');

        return self::SUCCESS;
    }
}
