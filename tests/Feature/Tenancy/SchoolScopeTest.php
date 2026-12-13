<?php

declare(strict_types=1);

namespace Tests\Feature\Tenancy;

use App\Modules\Schools\Models\AcademicYear;
use App\Modules\Schools\Models\SchoolClass;
use App\Support\Tenancy\CurrentSchool;
use App\Support\Tenancy\TenantMismatchException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

final class SchoolScopeTest extends TestCase
{
    use BuildsTenants, RefreshDatabase;

    public function test_with_no_active_school_queries_return_nothing(): void
    {
        $this->makeSchool('A');

        $this->assertFalse(app(CurrentSchool::class)->isSet());
        $this->assertSame(0, SchoolClass::query()->count());
        $this->assertSame(0, AcademicYear::query()->count());
    }

    public function test_queries_return_only_the_active_schools_rows(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');
        $current = app(CurrentSchool::class);

        $current->runAs($a['school']->id, function () use ($a): void {
            $this->assertEqualsCanonicalizing(['Class A-assigned', 'Class A-unassigned'], SchoolClass::query()->pluck('name')->all());
            $this->assertSame([$a['year']->id], AcademicYear::query()->pluck('id')->all());
        });

        $current->runAs($b['school']->id, function (): void {
            $this->assertEqualsCanonicalizing(['Class B-assigned', 'Class B-unassigned'], SchoolClass::query()->pluck('name')->all());
        });
    }

    public function test_a_record_from_another_school_cannot_be_found_by_id(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');

        app(CurrentSchool::class)->runAs($a['school']->id, function () use ($b): void {
            $this->assertNull(SchoolClass::query()->find($b['assignedClass']->id));
            $this->assertNull(SchoolClass::query()->where('public_id', $b['assignedClass']->public_id)->first());
        });
    }

    public function test_run_as_restores_the_previous_context(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');
        $current = app(CurrentSchool::class);

        $current->set($a['school']->id);
        $current->runAs($b['school']->id, fn () => $this->assertSame($b['school']->id, $current->id()));
        $this->assertSame($a['school']->id, $current->id());

        try {
            $current->runAs($b['school']->id, fn () => throw new \RuntimeException('boom'));
        } catch (\RuntimeException) {
        }
        $this->assertSame($a['school']->id, $current->id(), 'Context must be restored even when the callback throws.');
    }

    public function test_creating_without_an_active_school_is_refused(): void
    {
        $a = $this->makeSchool('A');

        $this->expectException(TenantMismatchException::class);
        SchoolClass::factory()->create(['school_id' => $a['school']->id, 'academic_year_id' => $a['year']->id, 'grade_level_id' => $a['grade']->id]);
    }

    public function test_creating_a_record_for_a_different_school_is_refused(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');

        $this->expectException(TenantMismatchException::class);

        app(CurrentSchool::class)->runAs($a['school']->id, fn () => SchoolClass::factory()->create([
            'school_id' => $b['school']->id, 'academic_year_id' => $b['year']->id, 'grade_level_id' => $b['grade']->id,
        ]));
    }

    public function test_the_school_id_is_filled_from_the_active_school(): void
    {
        $a = $this->makeSchool('A');

        $class = app(CurrentSchool::class)->runAs($a['school']->id, fn () => SchoolClass::query()->create([
            'academic_year_id' => $a['year']->id, 'grade_level_id' => $a['grade']->id, 'name' => 'Auto',
        ]));

        $this->assertSame($a['school']->id, $class->school_id);
    }

    public function test_a_record_cannot_be_moved_to_another_school(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');

        $this->expectException(TenantMismatchException::class);

        app(CurrentSchool::class)->runAs($a['school']->id, function () use ($a, $b): void {
            $class = SchoolClass::query()->findOrFail($a['assignedClass']->id);
            $class->school_id = $b['school']->id;
            $class->save();
        });
    }
}
