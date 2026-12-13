<?php

declare(strict_types=1);

namespace App\Modules\Activities\Livewire;

use App\Modules\Activities\Actions\LearnerModeActions;
use App\Modules\Curriculum\Models\Language;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** The grown-up's start page: set a PIN once, then pick a child and a language and hand over the device. */
#[Layout('components.layouts.portal')]
final class GuardianLearnPage extends Component
{
    public string $learner = '';

    public string $locale = '';

    public string $current_password = '';

    public string $pin = '';

    public string $pin_confirmation = '';

    public function setPin(LearnerModeActions $actions): void
    {
        $actions->setPin(auth()->user(), $this->current_password, $this->pin, $this->pin_confirmation);
        $this->reset('current_password', 'pin', 'pin_confirmation');
        $this->resetValidation();
        session()->now('status', __('activities.pin.saved'));
    }

    public function start(LearnerModeActions $actions): mixed
    {
        $actions->enter(auth()->user(), $this->learner, $this->locale);

        return redirect()->route('learn.home');
    }

    public function render(): View
    {
        $user = auth()->user();

        return view('activities.guardian-learn', [
            'children' => Learner::query()->where('status', Learner::STATUS_ACTIVE)
                ->whereIn('learners.id', Guardianship::query()->where('user_id', $user?->id)->where('status', Guardianship::STATUS_ACTIVE)->select('learner_id'))
                ->orderBy('display_name')->get(['public_id', 'display_name']),
            'languages' => Language::query()->where('is_content_language', true)->orderBy('code')->get(),
            'hasPin' => $user?->pin_hash !== null,
        ])->title(__('activities.learn.title'));
    }
}
