<?php

declare(strict_types=1);

namespace App\Modules\Activities\Livewire;

use App\Modules\Activities\Actions\ManageActivity;
use App\Modules\Activities\Models\Activity;
use App\Modules\Activities\Types\ActivityTypeRegistry;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.portal')]
final class ActivityLibraryPage extends Component
{
    public string $activity_type = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Activity::class);
    }

    public function create(ManageActivity $action): mixed
    {
        $activity = $action->create(auth()->user(), $this->activity_type);

        return redirect()->route('activities.editor', $activity->public_id);
    }

    public function render(ActivityTypeRegistry $types): View
    {
        return view('activities.library', [
            'activities' => Activity::query()->with('versions.translations')->orderByDesc('id')->limit(100)->get(),
            'types' => $types->all(),
            'canManage' => auth()->user()?->can('manage', Activity::class) ?? false,
        ])->title(__('activities.library.title'));
    }
}
