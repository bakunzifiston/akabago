<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Modules\Curriculum\Models\GradeLevel;
use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\PlatformRoleAssignment;
use App\Modules\Identity\Models\User;
use App\Modules\Schools\Enums\TeacherRole;
use App\Modules\Schools\Models\AcademicYear;
use App\Modules\Schools\Models\ClassTeacherAssignment;
use App\Modules\Schools\Models\School;
use App\Modules\Schools\Models\SchoolClass;
use App\Modules\Schools\Models\SchoolMembership;
use App\Modules\Schools\Services\ActiveSchoolResolver;
use App\Support\Tenancy\CurrentSchool;

/** Builds fully fake schools (never real data) for isolation tests. */
trait BuildsTenants
{
    /**
     * One school with an admin, two teachers, a year and two classes.
     * `$teacher` is assigned to `$assignedClass`. `$otherTeacher` is assigned to nothing.
     *
     * @return array{school: School, admin: User, teacher: User, otherTeacher: User, teacherMembership: SchoolMembership, year: AcademicYear, assignedClass: SchoolClass, unassignedClass: SchoolClass, grade: GradeLevel}
     */
    protected function makeSchool(string $label): array
    {
        $school = School::factory()->create(['name' => "School {$label}"]);

        $admin = User::factory()->create(['name' => "Admin {$label}"]);
        $teacher = User::factory()->create(['name' => "Teacher {$label}"]);
        $otherTeacher = User::factory()->create(['name' => "OtherTeacher {$label}"]);

        SchoolMembership::factory()->admin()->create(['school_id' => $school->id, 'user_id' => $admin->id]);
        $teacherMembership = SchoolMembership::factory()->create(['school_id' => $school->id, 'user_id' => $teacher->id]);
        SchoolMembership::factory()->create(['school_id' => $school->id, 'user_id' => $otherTeacher->id]);

        $grade = GradeLevel::factory()->create();

        $built = app(CurrentSchool::class)->runAs($school->id, function () use ($school, $grade, $label, $teacherMembership): array {
            $year = AcademicYear::factory()->create(['school_id' => $school->id, 'name' => "Year-{$label}", 'is_current' => true]);
            $assigned = SchoolClass::factory()->create(['academic_year_id' => $year->id, 'grade_level_id' => $grade->id, 'name' => "Class {$label}-assigned"]);
            $unassigned = SchoolClass::factory()->create(['academic_year_id' => $year->id, 'grade_level_id' => $grade->id, 'name' => "Class {$label}-unassigned"]);

            ClassTeacherAssignment::query()->create([
                'school_class_id' => $assigned->id,
                'school_membership_id' => $teacherMembership->id,
                'role' => TeacherRole::Main->value,
                'starts_on' => now()->subWeek()->toDateString(),
            ]);

            return ['year' => $year, 'assignedClass' => $assigned, 'unassignedClass' => $unassigned];
        });

        return [
            'school' => $school, 'admin' => $admin, 'teacher' => $teacher, 'otherTeacher' => $otherTeacher,
            'teacherMembership' => $teacherMembership, 'grade' => $grade, ...$built,
        ];
    }

    protected function platformAdmin(PlatformRole $role = PlatformRole::PlatformAdmin): User
    {
        $user = User::factory()->create(['name' => 'Platform '.$role->value]);
        PlatformRoleAssignment::query()->create(['user_id' => $user->id, 'role' => $role->value]);

        return $user;
    }

    /**
     * Session payload that asks to act for a school. It is still re-validated on every request.
     *
     * @return array<string, string>
     */
    protected function inSchool(School $school): array
    {
        return [ActiveSchoolResolver::SESSION_KEY => $school->public_id];
    }
}
