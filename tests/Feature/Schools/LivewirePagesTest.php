<?php

declare(strict_types=1);

namespace Tests\Feature\Schools;

use App\Modules\Schools\Livewire\AcademicYearsPage;
use App\Modules\Schools\Livewire\ClassesPage;
use App\Modules\Schools\Livewire\MyClassesPage;
use App\Modules\Schools\Livewire\SchoolsIndex;
use App\Modules\Schools\Models\ClassTeacherAssignment;
use App\Modules\Schools\Models\School;
use App\Modules\Schools\Models\SchoolClass;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

final class LivewirePagesTest extends TestCase
{
    use BuildsTenants, RefreshDatabase;

    public function test_platform_staff_can_add_a_school_through_the_page(): void
    {
        Livewire::actingAs($this->platformAdmin())->test(SchoolsIndex::class)
            ->set('name', 'Brand New School')->set('type', 'private')
            ->call('create')->assertHasNoErrors()->assertSee('Brand New School');

        $this->assertSame(1, School::query()->where('name', 'Brand New School')->count());
    }

    public function test_school_creation_validates_input(): void
    {
        Livewire::actingAs($this->platformAdmin())->test(SchoolsIndex::class)
            ->set('name', '')->set('type', 'nonsense')->call('create')
            ->assertHasErrors(['name', 'type']);
    }

    public function test_school_staff_cannot_open_the_schools_page(): void
    {
        $a = $this->makeSchool('A');

        Livewire::actingAs($a['admin'])->test(SchoolsIndex::class)->assertForbidden();
        Livewire::actingAs($a['teacher'])->test(SchoolsIndex::class)->assertForbidden();
    }

    public function test_a_school_admin_creates_a_class_and_sees_it(): void
    {
        $a = $this->makeSchool('A');
        app(CurrentSchool::class)->set($a['school']->id);

        Livewire::actingAs($a['admin'])->test(ClassesPage::class)
            ->set('academic_year', (string) $a['year']->id)->set('grade_level', (string) $a['grade']->id)
            ->set('name', 'Brand new class')->call('create')
            ->assertHasNoErrors()->assertSee('Brand new class');
    }

    public function test_a_tampered_year_id_from_another_school_is_rejected_by_the_page(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');
        app(CurrentSchool::class)->set($a['school']->id);

        Livewire::actingAs($a['admin'])->test(ClassesPage::class)
            ->set('academic_year', (string) $b['year']->id)->set('grade_level', (string) $a['grade']->id)
            ->set('name', 'Smuggled')->call('create')
            ->assertHasErrors(['academic_year']);

        app(CurrentSchool::class)->set($b['school']->id);
        $this->assertSame(0, SchoolClass::query()->where('name', 'Smuggled')->count());
    }

    public function test_assigning_a_class_of_another_school_through_the_page_fails(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');
        app(CurrentSchool::class)->set($a['school']->id);

        // Admin A sends B's class public id: the scoped lookup cannot find it, so it looks like it does not exist.
        Livewire::actingAs($a['admin'])->test(ClassesPage::class)
            ->set('teacher.'.$b['assignedClass']->public_id, (string) $a['teacherMembership']->id)
            ->call('assign', $b['assignedClass']->public_id)
            ->assertNotFound();

        app(CurrentSchool::class)->set($b['school']->id);
        $this->assertSame(1, ClassTeacherAssignment::query()->count(), 'No assignment may have been created in school B.');
    }

    public function test_a_teacher_cannot_create_classes_through_the_page(): void
    {
        $a = $this->makeSchool('A');
        app(CurrentSchool::class)->set($a['school']->id);

        Livewire::actingAs($a['teacher'])->test(ClassesPage::class)
            ->assertDontSee('Add a class')
            ->set('academic_year', (string) $a['year']->id)->set('grade_level', (string) $a['grade']->id)->set('name', 'Teacher class')
            ->call('create')->assertForbidden();

        $this->assertSame(0, SchoolClass::query()->where('name', 'Teacher class')->count());
    }

    public function test_the_years_page_validates_and_saves(): void
    {
        $a = $this->makeSchool('A');
        app(CurrentSchool::class)->set($a['school']->id);

        Livewire::actingAs($a['admin'])->test(AcademicYearsPage::class)
            ->set('name', '2050')->set('starts_on', '2050-01-01')->set('ends_on', '2049-01-01')->call('create')
            ->assertHasErrors(['ends_on'])
            ->set('ends_on', '2050-12-01')->call('create')->assertHasNoErrors()->assertSee('2050');
    }

    public function test_my_classes_only_lists_assigned_classes(): void
    {
        $a = $this->makeSchool('A');
        app(CurrentSchool::class)->set($a['school']->id);

        Livewire::actingAs($a['teacher'])->test(MyClassesPage::class)
            ->assertSee('Class A-assigned')->assertDontSee('Class A-unassigned');
    }
}
