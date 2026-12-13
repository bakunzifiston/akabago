<?php

declare(strict_types=1);

namespace App\Modules\Schools\Console;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Enums\MembershipType;
use App\Modules\Schools\Models\School;
use App\Modules\Schools\Models\SchoolMembership;
use App\Support\Audit\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Adds a school administrator or teacher and prints a one-time link to set their password.
 * A console stop-gap until invitation emails exist (Phase 2B). No password is typed or shown.
 */
final class AddSchoolStaff extends Command
{
    protected $signature = 'akabago:add-staff
        {school : The school public id}
        {email : Email address of the staff member}
        {--type=teacher : school_admin or teacher}
        {--name= : Display name (required for a new account)}';

    protected $description = 'Add a school administrator or teacher and print a one-time password link';

    public function handle(AuditLogger $audit): int
    {
        $type = MembershipType::tryFrom((string) $this->option('type'));
        $school = School::query()->where('public_id', (string) $this->argument('school'))->first();
        $email = Str::lower(trim((string) $this->argument('email')));

        if ($type === null || $school === null || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->components->error('Check the school id, email address and --type (school_admin or teacher).');

            return self::INVALID;
        }

        $user = User::query()->where('email', $email)->first();
        if ($user === null && blank($this->option('name'))) {
            $this->components->error('A new account needs --name.');

            return self::INVALID;
        }

        $user = DB::transaction(function () use ($user, $email, $school, $type, $audit): User {
            $user ??= User::query()->create(['name' => (string) $this->option('name'), 'email' => $email, 'password' => Str::random(64)]);
            $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save();

            $membership = SchoolMembership::query()->firstOrCreate(
                ['school_id' => $school->id, 'user_id' => $user->id, 'type' => $type->value],
                ['status' => SchoolMembership::STATUS_ACTIVE, 'started_on' => now(config('akabago.display_timezone'))->toDateString()],
            );

            $audit->record('school_membership.created', $membership, actorRole: 'console', schoolId: $school->id, changes: ['type' => $type->value, 'user_id' => $user->id]);

            return $user;
        });

        $url = route('password.reset', ['token' => Password::broker()->createToken($user), 'email' => $user->email]);

        $this->components->info("{$type->value} added to {$school->name}: {$user->email}");
        $this->line('One-time link to set the password:');
        $this->line($url);

        return self::SUCCESS;
    }
}
