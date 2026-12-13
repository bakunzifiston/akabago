<?php

declare(strict_types=1);

namespace Tests\Feature\Tenancy;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Enums\TeacherRole;
use App\Modules\Schools\Models\ClassTeacherAssignment;
use App\Modules\Schools\Models\SchoolClass;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

final class ClassVisibilityTest extends TestCase
{
    use BuildsTenants, RefreshDatabase;

    /**
     * @param  array<string, mixed>  $tenant
     * @return list<string>
     */
    private function visibleNames(array $tenant, User $user): array
    {
        return app(CurrentSchool::class)->runAs($tenant['school']->id, fn () => SchoolClass::query()->visibleTo($user)->orderBy('name')->pluck('name')->all());
    }

    public function test_admins_see_all_classes_teachers_only_their_own_and_strangers_none(): void
    {
        $a = $this->makeSchool('A');

        $this->assertSame(['Class A-assigned', 'Class A-unassigned'], $this->visibleNames($a, $a['admin']));
        $this->assertSame(['Class A-assigned'], $this->visibleNames($a, $a['teacher']));
        $this->assertSame([], $this->visibleNames($a, $a['otherTeacher']));
        $this->assertSame([], $this->visibleNames($a, User::factory()->create()));
    }

    public function test_an_ended_assignment_removes_access(): void
    {
        $a = $this->makeSchool('A');

        app(CurrentSchool::class)->runAs($a['school']->id, fn () => ClassTeacherAssignment::query()->update(['ends_on' => now()->subDay()->toDateString()]));

        $this->assertSame([], $this->visibleNames($a, $a['teacher']));
    }

    public function test_an_assignment_that_has_not_started_gives_no_access(): void
    {
        $a = $this->makeSchool('A');

        app(CurrentSchool::class)->runAs($a['school']->id, fn () => ClassTeacherAssignment::query()->update(['starts_on' => now()->addWeek()->toDateString()]));

        $this->assertSame([], $this->visibleNames($a, $a['teacher']));
    }

    public function test_an_assignment_in_school_a_gives_no_visibility_in_school_b(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');

        // Teacher A has no membership at B, so B's classes are invisible to them.
        $this->assertSame([], $this->visibleNames($b, $a['teacher']));
        $this->assertSame([], $this->visibleNames($b, $a['admin']));
    }

    public function test_the_policy_agrees_with_the_visibility_rule(): void
    {
        $a = $this->makeSchool('A');

        app(CurrentSchool::class)->runAs($a['school']->id, function () use ($a): void {
            $this->assertTrue(Gate::forUser($a['teacher'])->allows('view', $a['assignedClass']));
            $this->assertFalse(Gate::forUser($a['teacher'])->allows('view', $a['unassignedClass']));
            $this->assertFalse(Gate::forUser($a['otherTeacher'])->allows('view', $a['assignedClass']));
            $this->assertTrue(Gate::forUser($a['admin'])->allows('view', $a['unassignedClass']));

            $this->assertFalse(Gate::forUser($a['teacher'])->allows('create', SchoolClass::class), 'Teachers cannot create classes.');
            $this->assertFalse(Gate::forUser($a['teacher'])->allows('assignTeacher', $a['assignedClass']));
            $this->assertTrue(Gate::forUser($a['admin'])->allows('create', SchoolClass::class));
        });
    }

    public function test_a_school_admin_of_a_cannot_act_on_school_b_records_even_if_b_is_active(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');

        app(CurrentSchool::class)->runAs($b['school']->id, function () use ($a, $b): void {
            $class = SchoolClass::query()->findOrFail($b['assignedClass']->id);

            foreach (['view', 'update', 'assignTeacher'] as $ability) {
                $this->assertFalse(Gate::forUser($a['admin'])->allows($ability, $class), "Admin A must not {$ability} a class of B.");
            }
            $this->assertFalse(Gate::forUser($a['admin'])->allows('create', SchoolClass::class));
        });
    }

    public function test_a_record_from_a_non_active_school_is_denied_even_to_its_own_admin(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');

        // Admin A holds a class object of A while B is the active context: denied (wrong active school).
        $classOfA = app(CurrentSchool::class)->runAs($a['school']->id, fn () => SchoolClass::query()->findOrFail($a['assignedClass']->id));

        app(CurrentSchool::class)->runAs($b['school']->id, function () use ($a, $classOfA): void {
            $this->assertFalse(Gate::forUser($a['admin'])->allows('update', $classOfA));
        });
    }

    public function test_teacher_role_values_are_the_expected_set(): void
    {
        $this->assertSame(['main', 'assistant', 'subject'], array_map(fn (TeacherRole $r) => $r->value, TeacherRole::cases()));
    }
}
