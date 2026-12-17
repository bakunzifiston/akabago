<?php

declare(strict_types=1);

namespace App\Modules\People\Livewire;

use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** A guardian's own children. */
#[Layout('components.layouts.portal')]
final class MyChildrenPage extends Component
{
    public function render(): View
    {
        $user = auth()->user();

        return view('people.my-children', [
            'children' => Learner::query()->visibleTo($user)
                ->whereIn('learners.id', Guardianship::query()->where('user_id', $user?->id)->effective()->select('learner_id'))
                ->orderBy('display_name')->get(),
            // A count only: the paused child's name is not shown while nobody with authority is active.
            'pausedCount' => Guardianship::query()->where('user_id', $user?->id)->paused()->count(),
        ])->title(__('people.children.title'));
    }
}
