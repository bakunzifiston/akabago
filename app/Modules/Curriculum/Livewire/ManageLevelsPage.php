<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Livewire;

use App\Modules\Curriculum\Actions\CreateEducationLevel;
use App\Modules\Curriculum\Actions\CreateGradeLevel;
use App\Modules\Curriculum\Models\CurriculumFramework;
use App\Modules\Curriculum\Models\EducationLevel;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Education levels and class levels, entered from verified documents. Nothing is pre-filled. */
#[Layout('components.layouts.portal')]
final class ManageLevelsPage extends Component
{
    public string $level_code = '';

    public string $level_sequence = '';

    public string $grade_level = '';

    public string $grade_code = '';

    public string $grade_name = '';

    public string $grade_sequence = '';

    public string $age_min = '';

    public string $age_max = '';

    public function mount(): void
    {
        $this->authorize('create', CurriculumFramework::class);
    }

    public function createLevel(CreateEducationLevel $action): void
    {
        $action->handle(auth()->user(), ['code' => $this->level_code, 'sequence' => $this->level_sequence]);
        $this->reset('level_code', 'level_sequence');
        $this->resetValidation();
        session()->now('status', __('curriculum.levels.level_created'));
    }

    public function createGrade(CreateGradeLevel $action): void
    {
        $action->handle(auth()->user(), [
            'education_level_id' => $this->grade_level, 'code' => $this->grade_code, 'name' => $this->grade_name,
            'sequence' => $this->grade_sequence,
            'typical_age_min_months' => $this->age_min === '' ? null : $this->age_min,
            'typical_age_max_months' => $this->age_max === '' ? null : $this->age_max,
        ]);
        $this->reset('grade_code', 'grade_name', 'grade_sequence', 'age_min', 'age_max');
        $this->resetValidation();
        session()->now('status', __('curriculum.levels.grade_created'));
    }

    public function render(): View
    {
        return view('curriculum.levels', [
            'levels' => EducationLevel::query()->with('gradeLevels')->orderBy('sequence')->get(),
        ])->title(__('curriculum.levels.title'));
    }
}
