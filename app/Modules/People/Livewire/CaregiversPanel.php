<?php

declare(strict_types=1);

namespace App\Modules\People\Livewire;

use App\Modules\People\Actions\InviteCaregiver;
use App\Modules\People\Actions\ManageCaregivers;
use App\Modules\People\Enums\Relationship;
use App\Modules\People\Models\CaregiverInvitation;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * "Other adults" on a child's page. The guardian who may manage caregivers sees the list, can invite, cancel and
 * remove. Any other adult with access sees only how many adults can see the profile and a way to stop helping.
 * Only ever reached through an active guardianship: anyone else gets a 404.
 */
final class CaregiversPanel extends Component
{
    #[Locked]
    public string $learnerId = '';

    public string $email = '';

    public string $relationship = 'other';

    public function mount(string $learnerId): void
    {
        $this->learnerId = $learnerId;
        $this->learner();
    }

    public function invite(InviteCaregiver $action): void
    {
        $action->handle(auth()->user(), $this->learner(), $this->email, $this->relationship);

        $this->reset('email');
        $this->relationship = 'other';
        $this->resetValidation();
        session()->now('caregiver_status', __('people.caregivers.invited'));
    }

    public function cancelInvitation(string $invitationId, ManageCaregivers $action): void
    {
        $action->cancelInvitation(auth()->user(), $this->learner(), $invitationId);
        session()->now('caregiver_status', __('people.caregivers.cancelled'));
    }

    public function remove(int $guardianshipId, ManageCaregivers $action): void
    {
        $action->remove(auth()->user(), $this->learner(), $guardianshipId);
        session()->now('caregiver_status', __('people.caregivers.removed'));
    }

    public function leave(ManageCaregivers $action): mixed
    {
        $action->leave(auth()->user(), $this->learner());
        session()->flash('status', __('people.caregivers.left'));

        return redirect()->route('people.children');
    }

    public function render(): View
    {
        $learner = $this->learner();
        $manage = auth()->user()?->can('manageCaregivers', $learner) ?? false;
        $mine = Guardianship::query()->where('learner_id', $learner->id)->where('user_id', auth()->id())->effective()->firstOrFail();

        $adults = Guardianship::query()->where('learner_id', $learner->id)->where('status', Guardianship::STATUS_ACTIVE)->with('user:id,name')->orderByDesc('is_primary')->orderBy('id')->get();

        return view('people.caregivers-panel', [
            'manage' => $manage,
            'isPrimary' => $mine->is_primary,
            'adultCount' => $adults->count(),
            'adults' => $manage ? $adults : collect(),
            'invitations' => $manage ? CaregiverInvitation::query()->where('learner_id', $learner->id)->where('status', CaregiverInvitation::STATUS_INVITED)->where('expires_at', '>', now())->orderBy('id')->get() : collect(),
            'relationships' => Relationship::cases(),
            'selfId' => auth()->id(),
            'max' => CaregiverInvitation::MAX_ADULTS_PER_CHILD,
        ]);
    }

    private function learner(): Learner
    {
        return Learner::query()->where('public_id', $this->learnerId)
            ->whereIn('learners.id', Guardianship::query()->where('user_id', auth()->id())->effective()->select('learner_id'))
            ->firstOrFail();
    }
}
