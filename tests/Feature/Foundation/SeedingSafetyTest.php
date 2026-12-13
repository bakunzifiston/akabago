<?php

declare(strict_types=1);

namespace Tests\Feature\Foundation;

use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DevelopmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

final class SeedingSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_development_seeder_refuses_to_run_in_production(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('only runs in local or testing');

        (new DevelopmentSeeder)->run();
    }

    public function test_the_development_seeder_runs_in_the_testing_environment_and_only_creates_labelled_demo_data(): void
    {
        (new DevelopmentSeeder)->run();

        $this->assertGreaterThan(0, DB::table('users')->count());
        $this->assertSame(0, DB::table('users')->where('email', 'not like', '%@example.test')->count(), 'Every demo user must use the reserved example.test domain.');
        $this->assertSame(0, DB::table('schools')->where('name', 'not like', 'DEMO %')->count());
        $this->assertSame(0, DB::table('grade_levels')->where('is_placeholder', false)->count(), 'Demo grade levels must be flagged as placeholders.');
    }

    public function test_running_the_development_seeder_twice_does_not_duplicate_data(): void
    {
        (new DevelopmentSeeder)->run();
        $first = [DB::table('users')->count(), DB::table('schools')->count(), DB::table('school_classes')->count()];

        (new DevelopmentSeeder)->run();

        $this->assertSame($first, [DB::table('users')->count(), DB::table('schools')->count(), DB::table('school_classes')->count()]);
    }

    public function test_the_default_seeder_creates_no_users_and_only_draft_notices(): void
    {
        $before = DB::table('users')->count();

        (new DatabaseSeeder)->run();

        $this->assertSame($before, DB::table('users')->count());
        $this->assertSame(0, DB::table('policy_documents')->where('status', '!=', 'draft')->count(), 'Seeded notices must be drafts: only counsel may approve one.');
    }
}
