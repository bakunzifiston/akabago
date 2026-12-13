<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Curriculum\Models\EducationLevel;
use App\Modules\Curriculum\Models\GradeLevel;
use App\Modules\Curriculum\Models\Language;
use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\PlatformRoleAssignment;
use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\AcademicYear;
use App\Modules\Schools\Models\ClassTeacherAssignment;
use App\Modules\Schools\Models\School;
use App\Modules\Schools\Models\SchoolClass;
use App\Modules\Schools\Models\SchoolMembership;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * FAKE data for local development and demos. Never real people, never real children.
 *
 * Run explicitly:  php artisan db:seed --class=DevelopmentSeeder
 *
 * It refuses to run unless the environment is `local` or `testing`, so it cannot be used to put fake
 * records, or the well-known demo password below, into a production database. Every record is
 * labelled "DEMO" and every email uses the reserved example.test domain.
 */
class DevelopmentSeeder extends Seeder
{
    public const DEMO_PASSWORD = 'demo-password-123';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('DevelopmentSeeder creates fake data and only runs in local or testing environments.');
        }

        // Placeholder levels, clearly flagged. Real names and ages come from verified curriculum documents.
        $level = EducationLevel::query()->firstOrCreate(['code' => 'demo-level'], ['sequence' => 1, 'is_placeholder' => true]);
        $grade = GradeLevel::query()->firstOrCreate(
            ['code' => 'demo-grade-1'],
            ['education_level_id' => $level->id, 'name' => 'DEMO grade 1 (placeholder)', 'sequence' => 1, 'is_placeholder' => true],
        );

        $staff = $this->user('DEMO Platform Admin', 'platform@example.test');
        PlatformRoleAssignment::query()->firstOrCreate(['user_id' => $staff->id, 'role' => PlatformRole::PlatformAdmin->value]);

        // DEMO ONLY: enable English and Kinyarwanda as content languages so content can be authored in a demo.
        // In a real environment this is a deliberate decision made on the Languages page.
        Language::query()->whereIn('code', ['en', 'rw'])->update(['is_content_language' => true]);

        // Two content administrators, because a source document must be reviewed by someone other than its author.
        foreach (['one', 'two'] as $n) {
            $content = $this->user('DEMO Content Admin '.ucfirst($n), "content-{$n}@example.test");
            PlatformRoleAssignment::query()->firstOrCreate(['user_id' => $content->id, 'role' => PlatformRole::ContentAdmin->value]);
        }

        foreach (['One', 'Two'] as $label) {
            $school = School::query()->firstOrCreate(
                ['name' => "DEMO School {$label}"],
                ['type' => 'public', 'status' => School::STATUS_ACTIVE],
            );

            $admin = $this->user("DEMO Admin {$label}", 'admin-'.strtolower($label).'@example.test');
            $teacher = $this->user("DEMO Teacher {$label}", 'teacher-'.strtolower($label).'@example.test');

            SchoolMembership::query()->firstOrCreate(
                ['school_id' => $school->id, 'user_id' => $admin->id, 'type' => 'school_admin'],
                ['status' => 'active', 'started_on' => now()->subMonth()->toDateString()],
            );
            $teacherMembership = SchoolMembership::query()->firstOrCreate(
                ['school_id' => $school->id, 'user_id' => $teacher->id, 'type' => 'teacher'],
                ['status' => 'active', 'started_on' => now()->subMonth()->toDateString()],
            );

            app(CurrentSchool::class)->runAs($school->id, function () use ($grade, $label, $teacherMembership): void {
                $year = AcademicYear::query()->firstOrCreate(
                    ['name' => 'DEMO '.now()->year],
                    ['starts_on' => now()->startOfYear()->toDateString(), 'ends_on' => now()->endOfYear()->toDateString(), 'is_current' => true],
                );

                $class = SchoolClass::query()->firstOrCreate(
                    ['academic_year_id' => $year->id, 'grade_level_id' => $grade->id, 'name' => "DEMO Class {$label}-A"],
                    ['status' => 'active'],
                );
                SchoolClass::query()->firstOrCreate(
                    ['academic_year_id' => $year->id, 'grade_level_id' => $grade->id, 'name' => "DEMO Class {$label}-B"],
                    ['status' => 'active'],
                );

                ClassTeacherAssignment::query()->firstOrCreate(
                    ['school_class_id' => $class->id, 'school_membership_id' => $teacherMembership->id, 'role' => 'main'],
                    ['starts_on' => now()->subWeek()->toDateString()],
                );
            });
        }

        $this->command?->info('DEMO accounts (password: '.self::DEMO_PASSWORD.'): platform@, content-one@, content-two@, admin-one@, teacher-one@, admin-two@, teacher-two@ example.test');
    }

    private function user(string $name, string $email): User
    {
        $user = User::query()->firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => self::DEMO_PASSWORD],
        );

        // Not mass-assignable on purpose: only trusted code marks an address as verified.
        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return $user;
    }
}
