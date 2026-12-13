<?php

declare(strict_types=1);

namespace App\Modules\Schools\Livewire;

use App\Modules\Schools\Livewire\Concerns\ActsInSchool;
use App\Modules\Schools\Models\SchoolClass;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Teachers: the classes they are currently assigned to. (School admins see all classes of the school.) */
#[Layout('components.layouts.portal')]
final class MyClassesPage extends Component
{
    use ActsInSchool;

    public function mount(): void
    {
        $this->authorize('viewAny', SchoolClass::class);
    }

    public function render(): View
    {
        $this->authorize('viewAny', SchoolClass::class);

        return view('portal.my-classes', [
            'classes' => SchoolClass::query()->visibleTo(auth()->user())->with(['academicYear', 'gradeLevel'])->orderBy('name')->get(),
        ])->title(__('portal.my_classes.title'));
    }
}
