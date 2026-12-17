<?php

declare(strict_types=1);

namespace App\Modules\Identity\Console;

use App\Modules\Identity\Actions\ClearTwoFactor;
use App\Modules\Identity\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Clears a person's authenticator app, for staff who lost their phone AND their recovery codes.
 * Console only, on purpose: it is as powerful as an account takeover, so it needs server access, a short
 * reason code, and leaves an audit entry. The person sets up a new authenticator at their next sign-in.
 * Verify who is asking by a channel you trust BEFORE running it; the app cannot do that for you.
 */
final class ResetTwoFactor extends Command
{
    protected $signature = 'akabago:reset-two-factor
        {email : The account whose authenticator should be cleared}
        {--reason= : A short code for the audit log, for example lost-device (letters, digits, dashes; no names)}
        {--force : Do not ask for confirmation}';

    protected $description = 'Clear a user\'s authenticator app and sign them out everywhere';

    public function handle(ClearTwoFactor $clear): int
    {
        $reason = (string) $this->option('reason');
        if (preg_match('/^[a-z0-9-]{3,40}$/', $reason) !== 1) {
            $this->components->error('Give --reason as a short code (3 to 40 lowercase letters, digits or dashes), for example lost-device.');

            return self::INVALID;
        }

        $user = User::query()->where('email', Str::lower(trim((string) $this->argument('email'))))->first();
        if ($user === null) {
            $this->components->error('No account with that email.');

            return self::FAILURE;
        }

        if ($user->two_factor_secret === null) {
            $this->components->warn('That account has no authenticator set up. Nothing to clear.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm("Clear the authenticator for {$user->email} and sign them out everywhere?")) {
            return self::FAILURE;
        }

        $clear->handle(null, $user, $reason);

        $this->components->info('Authenticator cleared. They must set up a new one at their next sign-in.');

        return self::SUCCESS;
    }
}
