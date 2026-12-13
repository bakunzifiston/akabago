<?php

declare(strict_types=1);

namespace Tests\Feature\Tenancy;

use App\Modules\Schools\Enums\TeacherRole;
use App\Modules\Schools\Models\AcademicYear;
use App\Modules\Schools\Models\ClassTeacherAssignment;
use App\Modules\Schools\Models\SchoolClass;
use App\Modules\Schools\Models\Term;
use App\Support\Tenancy\BelongsToSchool;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

/**
 * Layer 4 of the isolation strategy: the DATABASE itself refuses cross-school references, even if
 * application code were wrong. These tests bypass the school scope on purpose, using raw inserts.
 */
final class DatabaseIntegrityTest extends TestCase
{
    use BuildsTenants, RefreshDatabase;

    public function test_a_class_cannot_point_at_another_schools_academic_year(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');

        $this->expectException(QueryException::class);

        DB::table('school_classes')->insert([
            'public_id' => (string) Str::ulid(),
            'school_id' => $a['school']->id,
            'academic_year_id' => $b['year']->id,
            'grade_level_id' => $a['grade']->id,
            'name' => 'Sneaky',
            'status' => 'active',
        ]);
    }

    public function test_a_term_cannot_belong_to_another_schools_academic_year(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');

        $this->expectException(QueryException::class);

        DB::table('terms')->insert([
            'school_id' => $a['school']->id, 'academic_year_id' => $b['year']->id,
            'name' => 'Sneaky', 'sequence' => 1, 'starts_on' => '2030-01-01', 'ends_on' => '2030-02-01',
        ]);
    }

    public function test_a_teacher_assignment_cannot_use_another_schools_class(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');

        $this->expectException(QueryException::class);

        DB::table('class_teacher_assignments')->insert([
            'school_id' => $a['school']->id,
            'school_class_id' => $b['assignedClass']->id,
            'school_membership_id' => $a['teacherMembership']->id,
            'role' => TeacherRole::Main->value, 'starts_on' => '2030-01-01',
        ]);
    }

    public function test_a_teacher_assignment_cannot_use_another_schools_teacher(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');

        $this->expectException(QueryException::class);

        DB::table('class_teacher_assignments')->insert([
            'school_id' => $a['school']->id,
            'school_class_id' => $a['assignedClass']->id,
            'school_membership_id' => $b['teacherMembership']->id,
            'role' => TeacherRole::Assistant->value, 'starts_on' => '2030-01-01',
        ]);
    }

    public function test_only_one_academic_year_per_school_can_be_current(): void
    {
        $a = $this->makeSchool('A');

        $this->expectException(QueryException::class);

        app(CurrentSchool::class)->runAs($a['school']->id, fn () => AcademicYear::factory()->create(['school_id' => $a['school']->id, 'is_current' => true]));
    }

    public function test_different_schools_can_each_have_a_current_year(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');

        $this->assertTrue($a['year']->is_current);
        $this->assertTrue($b['year']->is_current);
    }

    public function test_class_names_are_unique_per_school_year_and_level_but_reusable_across_schools(): void
    {
        $a = $this->makeSchool('A');

        try {
            app(CurrentSchool::class)->runAs($a['school']->id, fn () => SchoolClass::query()->create([
                'academic_year_id' => $a['year']->id, 'grade_level_id' => $a['grade']->id, 'name' => 'Class A-assigned',
            ]));
            $this->fail('Duplicate class name should be rejected.');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }

        $b = $this->makeSchool('B');
        app(CurrentSchool::class)->runAs($b['school']->id, fn () => SchoolClass::query()->create([
            'academic_year_id' => $b['year']->id, 'grade_level_id' => $b['grade']->id, 'name' => 'Class A-assigned',
        ]));
        $this->addToAssertionCount(1);
    }

    public function test_parent_rows_cannot_be_deleted_while_children_exist(): void
    {
        $a = $this->makeSchool('A');

        $this->expectException(QueryException::class);
        DB::table('academic_years')->where('id', $a['year']->id)->delete();
    }

    public function test_all_relevant_tables_use_innodb_and_utf8mb4(): void
    {
        foreach (['schools', 'school_memberships', 'academic_years', 'terms', 'school_classes', 'class_teacher_assignments', 'audit_logs'] as $table) {
            $row = DB::selectOne('select ENGINE as e, TABLE_COLLATION as c from information_schema.tables where table_schema = database() and table_name = ?', [$table]);
            $this->assertSame('InnoDB', $row->e, $table);
            $this->assertStringStartsWith('utf8mb4', $row->c, $table);
        }
    }

    public function test_models_are_covered_by_the_scope_that_this_file_bypasses(): void
    {
        // Guard: the raw-insert tests above only mean something if the scoped models really are scoped.
        foreach ([AcademicYear::class, Term::class, SchoolClass::class, ClassTeacherAssignment::class] as $model) {
            $this->assertContains(BelongsToSchool::class, class_uses_recursive($model), $model);
        }
    }
}
