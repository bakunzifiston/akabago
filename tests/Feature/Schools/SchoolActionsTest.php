<?php

declare(strict_types=1);

namespace Tests\Feature\Schools;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Actions\AssignTeacherToClass;
use App\Modules\Schools\Actions\CreateAcademicYear;
use App\Modules\Schools\Actions\CreateSchool;
use App\Modules\Schools\Actions\CreateSchoolClass;
use App\Modules\Schools\Models\AcademicYear;
use App\Modules\Schools\Models\ClassTeacherAssignment;
use App\Modules\Schools\Models\School;
use App\Modules\Schools\Models\SchoolClass;
use App\Support\Audit\AuditLog;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

/**
 * Layer 3 of the isolation strategy: the service layer re-checks authorisation and ownership itself,
 * so it stays safe even if a UI, route or Livewire component forgot to.
 */
final class SchoolActionsTest extends TestCase
{
    use BuildsTenants, RefreshDatabase;

    /**
     * @template T
     *
     * @param  \Closure(): T  $callback
     * @return T
     */
    private function as(School $school, \Closure $callback): mixed
    {
        return app(CurrentSchool::class)->runAs($school->id, $callback);
    }

    public function test_platform_staff_can_create_a_school_and_it_is_audited(): void
    {
        $staff = $this->platformAdmin();

        $school = app(CreateSchool::class)->handle($staff, ['name' => 'Fake School', 'type' => 'community', 'default_locale' => 'rw']);

        $this->assertSame('active', $school->status);
        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{26}$/', $school->public_id);
        $this->assertSame('school.created', AuditLog::query()->latest('id')->firstOrFail()->action);
    }

    public function test_school_staff_and_strangers_cannot_create_schools(): void
    {
        $a = $this->makeSchool('A');

        foreach ([$a['admin'], $a['teacher'], User::factory()->create()] as $user) {
            try {
                app(CreateSchool::class)->handle($user, ['name' => 'Nope', 'type' => 'public']);
                $this->fail('Should have been denied.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertSame(1, School::query()->where('name', 'Nope')->count() + 1);
    }

    public function test_school_validation_rejects_bad_input(): void
    {
        $staff = $this->platformAdmin();

        $this->expectException(ValidationException::class);
        app(CreateSchool::class)->handle($staff, ['name' => '', 'type' => 'nonsense', 'default_locale' => 'fr']);
    }

    public function test_a_class_cannot_be_created_with_another_schools_academic_year(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');

        $this->as($a['school'], function () use ($a, $b): void {
            try {
                app(CreateSchoolClass::class)->handle($a['admin'], [
                    'academic_year' => $b['year']->id, 'grade_level' => $a['grade']->id, 'name' => 'Smuggled',
                ]);
                $this->fail('A year of another school must not be accepted.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('academic_year', $e->errors());
            }
            $this->assertSame(0, SchoolClass::query()->where('name', 'Smuggled')->count());
        });
    }

    public function test_a_school_admin_can_create_a_class_in_their_own_school_only(): void
    {
        $a = $this->makeSchool('A');

        $class = $this->as($a['school'], fn () => app(CreateSchoolClass::class)->handle($a['admin'], [
            'academic_year' => $a['year']->id, 'grade_level' => $a['grade']->id, 'name' => 'New class', 'capacity' => 30,
        ]));

        $this->assertSame($a['school']->id, $class->school_id);
        $this->assertContains('school_class.created', AuditLog::query()->pluck('action')->all());
    }

    public function test_a_teacher_cannot_create_classes_years_or_assignments(): void
    {
        $a = $this->makeSchool('A');

        $this->as($a['school'], function () use ($a): void {
            foreach ([
                fn () => app(CreateSchoolClass::class)->handle($a['teacher'], ['academic_year' => $a['year']->id, 'grade_level' => $a['grade']->id, 'name' => 'X']),
                fn () => app(CreateAcademicYear::class)->handle($a['teacher'], ['name' => '2099', 'starts_on' => '2099-01-01', 'ends_on' => '2099-12-01']),
                fn () => app(AssignTeacherToClass::class)->handle($a['teacher'], $a['unassignedClass'], $a['teacherMembership']->id),
            ] as $attempt) {
                try {
                    $attempt();
                    $this->fail('Teacher must be denied.');
                } catch (AuthorizationException) {
                    $this->addToAssertionCount(1);
                }
            }
        });
    }

    public function test_a_school_admin_cannot_act_without_an_active_school(): void
    {
        $a = $this->makeSchool('A');

        $this->expectException(AuthorizationException::class);
        app(CreateSchoolClass::class)->handle($a['admin'], ['academic_year' => $a['year']->id, 'grade_level' => $a['grade']->id, 'name' => 'X']);
    }

    public function test_a_teacher_from_another_school_cannot_be_assigned(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');

        $this->as($a['school'], function () use ($a, $b): void {
            $this->expectException(ValidationException::class);
            app(AssignTeacherToClass::class)->handle($a['admin'], $a['unassignedClass'], $b['teacherMembership']->id);
        });
    }

    public function test_assigning_the_same_teacher_twice_the_same_day_is_a_validation_error_not_a_server_error(): void
    {
        $a = $this->makeSchool('A');

        $this->as($a['school'], function () use ($a): void {
            app(AssignTeacherToClass::class)->handle($a['admin'], $a['unassignedClass'], $a['teacherMembership']->id);

            try {
                app(AssignTeacherToClass::class)->handle($a['admin'], $a['unassignedClass'], $a['teacherMembership']->id);
                $this->fail('A repeat must be refused.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('teacher', $e->errors());
            }

            $this->assertSame(1, ClassTeacherAssignment::query()->where('school_class_id', $a['unassignedClass']->id)->count());
        });
    }

    public function test_a_teacher_can_be_assigned_and_it_is_audited(): void
    {
        $a = $this->makeSchool('A');

        $this->as($a['school'], function () use ($a): void {
            app(AssignTeacherToClass::class)->handle($a['admin'], $a['unassignedClass'], $a['teacherMembership']->id);

            $this->assertSame(2, ClassTeacherAssignment::query()->where('school_membership_id', $a['teacherMembership']->id)->count());
        });
        $this->assertContains('class_teacher.assigned', AuditLog::query()->pluck('action')->all());
    }

    public function test_academic_year_with_terms_is_created_atomically_and_switches_the_current_year(): void
    {
        $a = $this->makeSchool('A');

        $this->as($a['school'], function () use ($a): void {
            $year = app(CreateAcademicYear::class)->handle($a['admin'], [
                'name' => '2040', 'starts_on' => '2040-01-01', 'ends_on' => '2040-12-15', 'is_current' => true,
                'terms' => [
                    ['name' => 'Term 1', 'starts_on' => '2040-01-05', 'ends_on' => '2040-04-05'],
                    ['name' => 'Term 2', 'starts_on' => '2040-05-01', 'ends_on' => '2040-08-01'],
                ],
            ]);

            $this->assertTrue($year->is_current);
            $this->assertSame(2, $year->terms()->count());
            $this->assertFalse(AcademicYear::query()->findOrFail($a['year']->id)->is_current, 'The previous current year must be demoted.');
            $this->assertSame(1, AcademicYear::query()->where('is_current', true)->count());
        });
    }

    public function test_overlapping_or_out_of_range_terms_are_rejected_and_nothing_is_saved(): void
    {
        $a = $this->makeSchool('A');

        $this->as($a['school'], function () use ($a): void {
            foreach ([
                [['name' => 'T1', 'starts_on' => '2041-01-05', 'ends_on' => '2041-05-05'], ['name' => 'T2', 'starts_on' => '2041-05-01', 'ends_on' => '2041-08-01']],
                [['name' => 'T1', 'starts_on' => '2040-12-01', 'ends_on' => '2041-03-01']],
            ] as $terms) {
                try {
                    app(CreateAcademicYear::class)->handle($a['admin'], ['name' => '2041', 'starts_on' => '2041-01-01', 'ends_on' => '2041-12-15', 'terms' => $terms]);
                    $this->fail('Invalid terms must be rejected.');
                } catch (ValidationException) {
                    $this->addToAssertionCount(1);
                }
            }
            $this->assertSame(0, AcademicYear::query()->where('name', '2041')->count());
        });
    }
}
