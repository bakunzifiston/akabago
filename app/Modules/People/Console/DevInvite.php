<?php

declare(strict_types=1);

namespace App\Modules\People\Console;

use App\Modules\People\Actions\CreateProvisionalEnrollment;
use App\Modules\Schools\Enums\MembershipType;
use App\Modules\Schools\Models\SchoolClass;
use App\Modules\Schools\Models\SchoolMembership;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Console\Command;

/**
 * DEVELOPMENT ONLY. Creates a guardian invitation for a demo class and prints the link, because local
 * mail is only written to the log. It refuses to run outside local and testing environments.
 */
final class DevInvite extends Command
{
    protected $signature = 'akabago:dev-invite {class : Exact class name, e.g. "DEMO Class One-A"} {--email=guardian@example.test}';

    protected $description = '[local only] Invite a fake guardian to a demo class and print the invitation link';

    public function handle(CurrentSchool $current): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->components->error('This command only runs in local or testing environments.');

            return self::FAILURE;
        }

        $class = SchoolClass::query()->withoutGlobalScopes()->where('name', (string) $this->argument('class'))->first();
        if ($class === null) {
            $this->components->error('No class with that name. Run: php artisan db:seed --class=DevelopmentSeeder');

            return self::FAILURE;
        }

        $admin = SchoolMembership::query()->with('user')->where('school_id', $class->school_id)
            ->where('type', MembershipType::SchoolAdmin->value)->firstOrFail()->user;

        $url = $current->runAs($class->school_id, function () use ($admin, $class): string {
            [, $token] = app(CreateProvisionalEnrollment::class)->handle($admin, $class, (string) $this->option('email'));

            return route('invitation.show', ['token' => $token]);
        });

        $this->line($url);

        return self::SUCCESS;
    }
}
