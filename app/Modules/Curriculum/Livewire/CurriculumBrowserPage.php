<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Livewire;

use App\Modules\Curriculum\Models\Competency;
use App\Modules\Curriculum\Models\CurriculumFramework;
use App\Modules\Curriculum\Models\GradeLevel;
use App\Modules\Curriculum\Models\LearningArea;
use App\Modules\Curriculum\Models\LearningOutcome;
use App\Modules\Curriculum\Models\Skill;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Read-only browser for curriculum. Everyone signed in sees ACTIVE frameworks. Only people who manage
 * curriculum can also see drafts and retired versions.
 */
#[Layout('components.layouts.portal')]
final class CurriculumBrowserPage extends Component
{
    #[Url(as: 'framework', history: false)]
    public string $selected = '';

    public function mount(): void
    {
        $this->authorize('viewAny', CurriculumFramework::class);
    }

    public function render(): View
    {
        $user = auth()->user();
        $locale = app()->getLocale();

        $frameworks = CurriculumFramework::query()->orderBy('precedence')->orderBy('name')->get()
            ->filter(fn (CurriculumFramework $f) => $user?->can('view', $f) ?? false)->values();

        $framework = $frameworks->firstWhere('public_id', $this->selected) ?? $frameworks->first();

        $tree = null;
        if ($framework !== null) {
            $areas = LearningArea::query()->where('framework_id', $framework->id)->with('translations')->orderBy('sequence')->orderBy('id')->get();
            $competencies = Competency::query()->where('framework_id', $framework->id)->with('translations')->orderBy('sequence')->orderBy('id')->get();
            $skills = Skill::query()->where('framework_id', $framework->id)->with('translations')->orderBy('sequence')->orderBy('id')->get();
            $outcomes = LearningOutcome::query()->where('framework_id', $framework->id)->with(['translations', 'skills'])->orderBy('sequence')->orderBy('id')->get();
            $grades = GradeLevel::query()->pluck('name', 'id');

            $tree = compact('areas', 'competencies', 'skills', 'outcomes', 'grades');
        }

        return view('curriculum.browser', [
            'frameworks' => $frameworks,
            'framework' => $framework,
            'tree' => $tree,
            'locale' => $locale,
            'canManage' => $user?->can('create', CurriculumFramework::class) ?? false,
        ])->title(__('curriculum.browser.title'));
    }
}
