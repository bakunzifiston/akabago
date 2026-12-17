<?php

declare(strict_types=1);

namespace App\Modules\Activities\Livewire;

use App\Modules\Activities\Models\ActivityAttempt;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** A plain, descriptive record of practice for the child's guardian. No scores, no ranking, no labels. */
final class ChildPractice extends Component
{
    #[Locked]
    public string $learnerId = '';

    public function mount(string $learnerId): void
    {
        $this->learnerId = $learnerId;
        $this->learner();   // 404 unless this user is the child's guardian
    }

    public function render(): View
    {
        $learner = $this->learner();
        $attempts = ActivityAttempt::query()->where('learner_id', $learner->id)->orderByDesc('occurred_at');

        return view('activities.child-practice', [
            'total' => (clone $attempts)->count(),
            'last' => (clone $attempts)->value('occurred_at'),
            'recent' => (clone $attempts)->with(['version.translations'])->limit(5)->get(),
        ]);
    }

    private function learner(): Learner
    {
        return Learner::query()->where('public_id', $this->learnerId)
            ->whereIn('learners.id', Guardianship::query()->where('user_id', auth()->id())->effective()->where('can_view_progress', true)->select('learner_id'))->firstOrFail();
    }
}
