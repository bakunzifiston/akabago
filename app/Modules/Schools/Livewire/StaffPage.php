<?php

declare(strict_types=1);

namespace App\Modules\Schools\Livewire;

use App\Modules\Schools\Actions\EndStaffMembership;
use App\Modules\Schools\Actions\InviteStaffMember;
use App\Modules\Schools\Actions\UpdateStaffMember;
use App\Modules\Schools\Enums\MembershipType;
use App\Modules\Schools\Livewire\Concerns\ActsInSchool;
use App\Modules\Schools\Models\SchoolMembership;
use App\Modules\Schools\Services\MembershipResolver;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** School administrators (and platform staff acting in a school): see staff, add a teacher, end a role. */
#[Layout('components.layouts.portal')]
final class StaffPage extends Component
{
    use ActsInSchool;

    public string $name = '';

    public string $email = '';

    public string $type = 'teacher';

    /** the membership being edited (set only by startEdit(), never by the browser) */
    #[Locked]
    public int $editingId = 0;

    public string $edit_name = '';

    public string $edit_staff_number = '';

    public function mount(): void
    {
        $this->guard();
    }

    public function invite(InviteStaffMember $action): void
    {
        $this->guard();
        $type = MembershipType::tryFrom($this->type);
        if ($type === null) {
            throw ValidationException::withMessages(['type' => __('portal.staff.fields.type')]);
        }

        $action->handle(auth()->user(), $this->name, $this->email, $type);

        $this->reset('name', 'email');
        $this->type = 'teacher';
        $this->resetValidation();
        session()->now('status', __('portal.staff.invited'));
    }

    public function startEdit(int $membershipId): void
    {
        $this->guard();
        $membership = SchoolMembership::query()->where('school_id', (int) app(CurrentSchool::class)->id())->with('user')->findOrFail($membershipId);
        abort_unless($membership->type->value === 'teacher' || auth()->user()?->isPlatformStaff(), 403);

        $this->editingId = $membership->id;
        $this->edit_name = $membership->user->name;
        $this->edit_staff_number = (string) $membership->staff_number;
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->reset('editingId', 'edit_name', 'edit_staff_number');
        $this->resetValidation();
    }

    public function saveEdit(UpdateStaffMember $action): void
    {
        $this->guard();
        abort_if($this->editingId === 0, 404);

        $changed = $action->handle(auth()->user(), $this->editingId, $this->edit_name, $this->edit_staff_number);

        $this->cancelEdit();
        session()->now('status', $changed === [] ? __('portal.staff.nothing_changed') : __('portal.staff.updated'));
    }

    public function end(int $membershipId, EndStaffMembership $action): void
    {
        $this->guard();
        $action->handle(auth()->user(), $membershipId);
        session()->now('status', __('portal.staff.ended'));
    }

    public function render(): View
    {
        $this->guard();

        $schoolId = (int) app(CurrentSchool::class)->id();

        return view('portal.staff', [
            'staff' => SchoolMembership::query()->inForce()->with('user')->where('school_id', $schoolId)->orderBy('type')->get()->sortBy(fn (SchoolMembership $m): string => $m->type->value.$m->user->name),
            'canCreateAdmins' => (bool) auth()->user()?->isPlatformStaff(),
            'selfId' => auth()->id(),
        ])->title(__('portal.staff.title'));
    }

    private function guard(): void
    {
        $schoolId = app(CurrentSchool::class)->id();
        abort_unless($schoolId !== null && app(MembershipResolver::class)->canManage(auth()->user(), $schoolId), 403);
    }
}
