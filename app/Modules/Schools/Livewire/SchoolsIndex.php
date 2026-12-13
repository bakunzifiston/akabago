<?php

declare(strict_types=1);

namespace App\Modules\Schools\Livewire;

use App\Modules\Schools\Actions\CreateSchool;
use App\Modules\Schools\Livewire\Concerns\ActsInSchool;
use App\Modules\Schools\Models\School;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Platform staff: onboard and list schools. */
#[Layout('components.layouts.portal')]
final class SchoolsIndex extends Component
{
    use ActsInSchool;

    public string $name = '';

    public string $type = 'public';

    public string $school_code = '';

    public string $contact_email = '';

    public string $contact_phone = '';

    public function mount(): void
    {
        $this->authorize('viewAny', School::class);
    }

    public function create(CreateSchool $action): void
    {
        $action->handle(auth()->user(), [
            'name' => $this->name,
            'type' => $this->type,
            'school_code' => $this->school_code === '' ? null : $this->school_code,
            'contact_email' => $this->contact_email === '' ? null : $this->contact_email,
            'contact_phone' => $this->contact_phone === '' ? null : $this->contact_phone,
        ]);

        $this->reset('name', 'school_code', 'contact_email', 'contact_phone');
        $this->resetValidation();
        session()->now('status', __('portal.schools.created'));
    }

    public function render(): View
    {
        $this->authorize('viewAny', School::class);

        return view('portal.schools-index', [
            'schools' => School::query()->orderBy('name')->limit(200)->get(),
            'types' => CreateSchool::TYPES,
        ])->title(__('portal.schools.title'));
    }
}
