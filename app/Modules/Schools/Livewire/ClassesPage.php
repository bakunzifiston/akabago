<?php

declare(strict_types=1);

namespace App\Modules\Schools\Livewire;

use App\Modules\Curriculum\Models\GradeLevel;
use App\Modules\Schools\Actions\AssignTeacherToClass;
use App\Modules\Schools\Actions\CreateSchoolClass;
use App\Modules\Schools\Enums\MembershipType;
use App\Modules\Schools\Livewire\Concerns\ActsInSchool;
use App\Modules\Schools\Models\AcademicYear;
use App\Modules\Schools\Models\SchoolClass;
use App\Modules\Schools\Models\SchoolMembership;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** School administrators: create classes and assign teachers. */
#[Layout('components.layouts.portal')]
final class ClassesPage extends Component
{
    use ActsInSchool;

    public string $academic_year = '';

    public string $grade_level = '';

    public string $name = '';

    public string $stream = '';

    public string $capacity = '';

    /** @var array<string, string> chosen teacher membership id, keyed by class public id */
    public array $teacher = [];

    public function mount(): void
    {
        $this->authorize('viewAny', SchoolClass::class);
    }

    public function create(CreateSchoolClass $action): void
    {
        $action->handle(auth()->user(), [
            'academic_year' => $this->academic_year,
            'grade_level' => $this->grade_level,
            'name' => $this->name,
            'stream' => $this->stream === '' ? null : $this->stream,
            'capacity' => $this->capacity === '' ? null : $this->capacity,
        ]);

        $this->reset('name', 'stream', 'capacity');
        $this->resetValidation();
        session()->now('status', __('portal.classes.created'));
    }

    public function assign(string $classPublicId, AssignTeacherToClass $action): void
    {
        // The lookup is school-scoped, so another school's class id is "not found", whatever the browser sent.
        $class = SchoolClass::query()->where('public_id', $classPublicId)->firstOrFail();

        $action->handle(auth()->user(), $class, (int) ($this->teacher[$classPublicId] ?? 0));

        unset($this->teacher[$classPublicId]);
        session()->now('status', __('portal.classes.teacher_assigned'));
    }

    public function render(): View
    {
        $this->authorize('viewAny', SchoolClass::class);

        $user = auth()->user();
        $schoolId = app(CurrentSchool::class)->id();

        $teachers = $schoolId === null ? collect() : SchoolMembership::query()
            ->inForce()->with('user')
            ->where('school_id', $schoolId)->where('type', MembershipType::Teacher->value)->get();

        return view('portal.classes', [
            'classes' => SchoolClass::query()->visibleTo($user)->with(['academicYear', 'gradeLevel', 'teacherAssignments.membership.user'])->orderBy('name')->get(),
            'years' => AcademicYear::query()->orderByDesc('starts_on')->get(),
            'grades' => GradeLevel::query()->orderBy('sequence')->get(),
            'teachers' => $teachers,
            'canManage' => $user?->can('create', SchoolClass::class) ?? false,
        ])->title(__('portal.classes.title'));
    }
}
