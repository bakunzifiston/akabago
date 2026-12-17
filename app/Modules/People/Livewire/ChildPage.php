<?php

declare(strict_types=1);

namespace App\Modules\People\Livewire;

use App\Modules\People\Actions\CorrectLearnerProfile;
use App\Modules\People\Actions\DeleteLearner;
use App\Modules\People\Actions\WithdrawConsent;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use App\Modules\People\Models\LearnerEnrollment;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** One child, seen by their guardian: details, what was consented to, and the right to withdraw or delete. */
#[Layout('components.layouts.portal')]
final class ChildPage extends Component
{
    #[Locked]
    public string $learnerId = '';

    public string $confirm_delete = '';

    public bool $editing = false;

    public string $display_name = '';

    public string $birth_year = '';

    public string $birth_month = '';

    public function mount(string $learnerId): void
    {
        $this->learnerId = $learnerId;
        $this->authorize('view', $this->learner());
    }

    public function edit(): void
    {
        $learner = $this->learner();
        $this->authorize('correctProfile', $learner);

        $this->display_name = $learner->display_name;
        $this->birth_year = (string) ($learner->birth_year ?? '');
        $this->birth_month = (string) ($learner->birth_month ?? '');
        $this->resetErrorBag();
        $this->editing = true;
    }

    public function cancelEdit(): void
    {
        $this->editing = false;
        $this->resetErrorBag();
    }

    public function save(CorrectLearnerProfile $action): void
    {
        $action->handle(auth()->user(), $this->learner(), [
            'display_name' => $this->display_name,
            'birth_year' => $this->birth_year === '' ? null : $this->birth_year,
            'birth_month' => $this->birth_month === '' ? null : $this->birth_month,
        ]);

        $this->editing = false;
        session()->now('status', __('people.child.corrected'));
    }

    public function withdraw(WithdrawConsent $action): void
    {
        $action->handle(auth()->user(), $this->learner());
        session()->now('status', __('people.child.withdrawn'));
    }

    public function delete(DeleteLearner $action): mixed
    {
        $learner = $this->learner();

        // A typed confirmation guards against an accidental, irreversible click.
        if (trim($this->confirm_delete) !== $learner->display_name) {
            $this->addError('confirm_delete', __('people.child.delete_mismatch'));

            return null;
        }

        $action->handle(auth()->user(), $learner);
        session()->flash('status', __('people.child.deleted'));

        return redirect()->route('people.children');
    }

    public function render(): View
    {
        $learner = $this->learner();

        return view('people.child', [
            'learner' => $learner,
            'consents' => $learner->consentRecords()->with(['purpose', 'policyDocument'])->orderBy('id')->get(),
            'enrollments' => LearnerEnrollment::query()->withoutGlobalScopes()->where('learner_id', $learner->id)
                ->join('school_classes', 'school_classes.id', '=', 'learner_enrollments.school_class_id')
                ->join('schools', 'schools.id', '=', 'learner_enrollments.school_id')
                ->select('learner_enrollments.status', 'school_classes.name as class_name', 'schools.name as school_name')->get(),
            'canManage' => auth()->user()?->can('delete', $learner) ?? false,
            'canConsent' => auth()->user()?->can('withdrawConsent', $learner) ?? false,
            'canCorrect' => auth()->user()?->can('correctProfile', $learner) ?? false,
        ])->title($learner->display_name);
    }

    private function learner(): Learner
    {
        // This page shows consent details and the right to delete: it is for GUARDIANS ONLY. School staff
        // reach a child only through a class roster, and see a name there and nothing else. Anyone who is
        // not this child's guardian gets a 404, not a 403, so the page does not even confirm it exists.
        return Learner::query()
            ->whereIn('learners.id', Guardianship::query()->where('user_id', auth()->id())->effective()->select('learner_id'))
            ->where('public_id', $this->learnerId)->firstOrFail();
    }
}
