<?php

declare(strict_types=1);

namespace App\Modules\People\Livewire;

use App\Modules\People\Actions\CreateProvisionalEnrollment;
use App\Modules\People\Models\Learner;
use App\Modules\People\Models\LearnerEnrollment;
use App\Modules\People\Models\ProvisionalEnrollment;
use App\Modules\Schools\Livewire\Concerns\ActsInSchool;
use App\Modules\Schools\Models\SchoolClass;
use App\Support\Audit\AuditLogger;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Staff: who is in this class, and invitations to guardians. Learners are shown by display name only. */
#[Layout('components.layouts.portal')]
final class ClassRosterPage extends Component
{
    use ActsInSchool;

    #[Locked]
    public string $classId = '';

    public string $guardian_email = '';

    public function mount(string $classId): void
    {
        $this->classId = $classId;
        $this->authorize('view', $this->class());
    }

    public function invite(CreateProvisionalEnrollment $action): void
    {
        $action->handle(auth()->user(), $this->class(), $this->guardian_email);

        $this->reset('guardian_email');
        $this->resetValidation();
        session()->now('status', __('people.class.invited'));
    }

    public function cancel(string $publicId): void
    {
        $this->authorize('inviteGuardian', $this->class());

        $invitation = ProvisionalEnrollment::query()->where('school_class_id', $this->class()->id)
            ->where('public_id', $publicId)->where('status', ProvisionalEnrollment::STATUS_INVITED)->firstOrFail();

        $invitation->forceFill([
            'status' => ProvisionalEnrollment::STATUS_CANCELLED, 'closed_at' => now(),
            'guardian_email' => '[removed]', 'guardian_email_hash' => hash('sha256', $invitation->public_id),
        ])->save();

        session()->now('status', __('people.class.cancelled'));
    }

    public function render(AuditLogger $audit): View
    {
        $class = $this->class();
        // Re-checked on every render, not only on the first load: what the browser sends back is never trusted.
        $this->authorize('view', $class);
        $user = auth()->user();

        // Learners reachable through this class AND visible to this user (teachers: only their own classes).
        $learners = Learner::query()->visibleTo($user)
            ->whereIn('learners.id', LearnerEnrollment::query()->where('school_class_id', $class->id)->where('status', 'active')->select('learner_id'))
            ->orderBy('display_name')->get(['learners.id', 'learners.public_id', 'learners.display_name']);

        // Staff reading children's names is itself a sensitive event: record that it happened (ids only).
        $audit->record('class.learners_viewed', $class, actorUserId: $user?->id, schoolId: $class->school_id, changes: ['count' => $learners->count()]);

        return view('people.class-roster', [
            'class' => $class->load(['academicYear', 'gradeLevel']),
            'learners' => $learners,
            'invitations' => ProvisionalEnrollment::query()->where('school_class_id', $class->id)->orderByDesc('id')->limit(100)->get(),
        ])->title($class->name);
    }

    private function class(): SchoolClass
    {
        // School-scoped lookup: another school's class id is simply "not found".
        return SchoolClass::query()->where('public_id', $this->classId)->firstOrFail();
    }
}
