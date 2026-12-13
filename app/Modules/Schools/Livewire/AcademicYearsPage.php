<?php

declare(strict_types=1);

namespace App\Modules\Schools\Livewire;

use App\Modules\Schools\Actions\CreateAcademicYear;
use App\Modules\Schools\Livewire\Concerns\ActsInSchool;
use App\Modules\Schools\Models\AcademicYear;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** School administrators: academic years and their terms. */
#[Layout('components.layouts.portal')]
final class AcademicYearsPage extends Component
{
    use ActsInSchool;

    public string $name = '';

    public string $starts_on = '';

    public string $ends_on = '';

    public bool $is_current = false;

    /** @var list<array{name: string, starts_on: string, ends_on: string}> */
    public array $terms = [['name' => '', 'starts_on' => '', 'ends_on' => '']];

    public function mount(): void
    {
        $this->authorize('viewAny', AcademicYear::class);
    }

    public function addTerm(): void
    {
        if (count($this->terms) < 6) {
            $this->terms[] = ['name' => '', 'starts_on' => '', 'ends_on' => ''];
        }
    }

    public function removeTerm(int $index): void
    {
        unset($this->terms[$index]);
        $this->terms = array_values($this->terms);
    }

    public function create(CreateAcademicYear $action): void
    {
        $terms = array_values(array_filter($this->terms, fn (array $t): bool => trim($t['name']) !== '' || $t['starts_on'] !== '' || $t['ends_on'] !== ''));

        $action->handle(auth()->user(), [
            'name' => $this->name,
            'starts_on' => $this->starts_on,
            'ends_on' => $this->ends_on,
            'is_current' => $this->is_current,
            'terms' => $terms,
        ]);

        $this->reset('name', 'starts_on', 'ends_on', 'is_current');
        $this->terms = [['name' => '', 'starts_on' => '', 'ends_on' => '']];
        $this->resetValidation();
        session()->now('status', __('portal.years.created'));
    }

    public function render(): View
    {
        $this->authorize('viewAny', AcademicYear::class);

        return view('portal.academic-years', [
            'years' => AcademicYear::query()->with('terms')->orderByDesc('starts_on')->get(),
            'canManage' => auth()->user()?->can('create', AcademicYear::class) ?? false,
        ])->title(__('portal.years.title'));
    }
}
