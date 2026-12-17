<?php

declare(strict_types=1);

namespace Tests\Feature\Demo;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\School;
use Database\Seeders\Demo\DemoDirectory as D;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/** The demo seeder's safety rules: blocked in production, repeatable, non-destructive, never touches real data. */
final class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    private const TABLES = [
        'users', 'schools', 'school_classes', 'school_memberships', 'class_teacher_assignments', 'learners', 'guardianships', 'learner_enrollments',
        'consent_records', 'notice_acknowledgements', 'provisional_enrollments', 'caregiver_invitations', 'content_items', 'content_item_versions',
        'media_assets', 'activities', 'activity_versions', 'activity_attempts', 'activity_attempt_responses', 'notifications', 'user_platform_roles', 'audit_logs',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    /** @return array<string, int> */
    private function counts(): array
    {
        return collect(self::TABLES)->mapWithKeys(fn (string $t): array => [$t => DB::table($t)->count()])->all();
    }

    public function test_it_refuses_to_run_in_production_and_creates_nothing(): void
    {
        $before = $this->counts();
        $original = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('only runs in local or testing');
            (new DemoSeeder)->run();
        } finally {
            $this->app['env'] = $original;
            $this->assertSame($before, $this->counts());
        }
    }

    public function test_it_also_refuses_for_staging_style_environments(): void
    {
        $original = $this->app['env'];

        foreach (['staging', 'production', 'prod', 'demo'] as $env) {
            $this->app['env'] = $env;
            try {
                (new DemoSeeder)->run();
                $this->fail("Must refuse in {$env}");
            } catch (RuntimeException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->app['env'] = $original;
        $this->assertSame(0, User::query()->where('email', 'like', '%@'.D::DOMAIN)->count());
    }

    public function test_running_it_twice_changes_nothing_the_second_time(): void
    {
        (new DemoSeeder)->run();
        $first = $this->counts();

        (new DemoSeeder)->run();

        $this->assertSame($first, $this->counts(), 'A repeat run must not create, duplicate or delete anything.');
        $this->assertGreaterThanOrEqual(19, $first['users']);
        $this->assertSame(2, School::query()->where('school_code', 'like', 'DEMO-%')->count());
    }

    public function test_real_accounts_and_data_are_never_touched_or_removed(): void
    {
        $realSchool = School::factory()->create(['name' => 'Real School Ltd', 'school_code' => 'REAL-001']);
        $real = User::factory()->create(['name' => 'Real Person', 'email' => 'real.person@school.rw', 'password' => 'a-real-password-1']);
        $hash = $real->password;
        $updated = $real->updated_at;

        (new DemoSeeder)->run();
        (new DemoSeeder)->run();

        $this->assertSame('Real Person', $real->fresh()->name);
        $this->assertSame($hash, $real->fresh()->password);
        $this->assertTrue($real->fresh()->updated_at->equalTo($updated));
        $this->assertTrue(Hash::check('a-real-password-1', $real->fresh()->password));
        $this->assertSame('Real School Ltd', $realSchool->fresh()->name);
        $this->assertSame(0, DB::table('school_memberships')->where('user_id', $real->id)->count());
    }

    public function test_every_demo_record_uses_the_reserved_demo_markers(): void
    {
        (new DemoSeeder)->run();

        $demoUsers = User::query()->where('email', 'like', '%@'.D::DOMAIN)->count();
        $this->assertSame(count(D::accounts()), $demoUsers);
        $this->assertSame(0, User::query()->where('email', 'not like', '%@'.D::DOMAIN)->count(), 'Seeding adds no people outside the reserved demo domain.');
        $this->assertSame(0, School::query()->where('school_code', 'not like', 'DEMO-%')->count());
        $this->assertSame(0, DB::table('school_classes')->where('name', 'not like', '%(demo)')->count());
        $this->assertSame(0, DB::table('grade_levels')->where('is_placeholder', false)->count(), 'No official level or curriculum is invented.');
        $this->assertSame(0, DB::table('curriculum_frameworks')->count());
    }

    public function test_credentials_are_unique_deterministic_and_strong(): void
    {
        $emails = $passwords = [];
        foreach (array_keys(D::accounts()) as $key) {
            $emails[] = D::email($key);
            $passwords[] = D::password($key);
            $this->assertSame(D::password($key), D::password($key), 'deterministic');
            $this->assertGreaterThanOrEqual(14, strlen(D::password($key)));
            $this->assertMatchesRegularExpression('/[a-z]/', D::password($key));
            $this->assertMatchesRegularExpression('/[A-Z]/', D::password($key));
            $this->assertMatchesRegularExpression('/\d/', D::password($key));
            $this->assertMatchesRegularExpression('/[^A-Za-z0-9]/', D::password($key));
        }

        $this->assertCount(count($emails), array_unique($emails));
        $this->assertCount(count($passwords), array_unique($passwords));
        $this->assertCount(count(D::pins()), array_unique(D::pins()));
        foreach (D::pins() as $pin) {
            $this->assertMatchesRegularExpression('/^\d{4}$/', $pin);
        }
    }

    public function test_the_credentials_document_is_git_ignored_and_not_written_by_tests(): void
    {
        $this->assertStringContainsString('/docs/demo-accounts.md', (string) file_get_contents(base_path('.gitignore')));

        $before = file_exists(base_path('docs/demo-accounts.md')) ? filemtime(base_path('docs/demo-accounts.md')) : null;
        (new DemoSeeder)->run();
        $after = file_exists(base_path('docs/demo-accounts.md')) ? filemtime(base_path('docs/demo-accounts.md')) : null;

        $this->assertSame($before, $after, 'The testing environment never writes the credentials file.');
    }
}
