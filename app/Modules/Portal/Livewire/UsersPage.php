<?php

declare(strict_types=1);

namespace App\Modules\Portal\Livewire;

use App\Modules\Identity\Actions\ClearTwoFactor;
use App\Modules\Identity\Actions\ReactivateUser;
use App\Modules\Identity\Actions\SuspendUser;
use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\UserAdministration;
use App\Modules\Schools\Models\SchoolMembership;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Platform staff: find an account, suspend or reactivate it, or clear a lost authenticator.
 *
 * Shows account facts only (name, email, status, staff roles, authenticator yes/no). It never shows anything
 * about children, guardianship or consent. Every change needs the administrator's own password again, a reason
 * code, and is written to the audit log.
 */
#[Layout('components.layouts.portal')]
final class UsersPage extends Component
{
    use WithPagination;

    #[Url(as: 'q', history: false)]
    public string $search = '';

    #[Url(as: 'status', history: false)]
    public string $status = '';

    /** public id of the account an action is pending for (set only by begin(), never by the browser) */
    #[Locked]
    public string $targetId = '';

    /** suspend | reactivate | two_factor */
    #[Locked]
    public string $pending = '';

    public string $reason = '';

    public string $confirm_password = '';

    public function mount(): void
    {
        $this->guard();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function begin(string $publicId, string $action): void
    {
        $this->guard();
        abort_unless(in_array($action, ['suspend', 'reactivate', 'two_factor'], true), 404);
        User::query()->where('public_id', $publicId)->firstOrFail();

        $this->targetId = $publicId;
        $this->pending = $action;
        $this->reason = '';
        $this->confirm_password = '';
        $this->resetErrorBag();
    }

    public function cancel(): void
    {
        $this->reset('targetId', 'pending', 'reason', 'confirm_password');
        $this->resetErrorBag();
    }

    public function confirm(SuspendUser $suspend, ReactivateUser $reactivate, ClearTwoFactor $clear): void
    {
        $this->guard();
        abort_unless(in_array($this->pending, ['suspend', 'reactivate', 'two_factor'], true), 404);
        $actor = auth()->user();
        $target = User::query()->where('public_id', $this->targetId)->firstOrFail();

        // Sensitive: the administrator proves who they are again, and guesses are throttled.
        $key = 'user-admin:'.$actor->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('confirm_password', __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]));

            return;
        }

        if (! Hash::check($this->confirm_password, $actor->password)) {
            RateLimiter::hit($key, 60);
            $this->addError('confirm_password', __('portal.users.password_wrong'));

            return;
        }

        RateLimiter::clear($key);
        $allowed = match ($this->pending) {
            'suspend' => UserAdministration::SUSPEND_REASONS,
            'reactivate' => UserAdministration::SUSPEND_REASONS,
            default => UserAdministration::TWO_FACTOR_REASONS,
        };

        if (! in_array($this->reason, $allowed, true)) {
            $this->addError('reason', __('portal.users.reason_required'));

            return;
        }

        match ($this->pending) {
            'suspend' => $suspend->handle($actor, $target, $this->reason),
            'reactivate' => $reactivate->handle($actor, $target, $this->reason),
            default => $clear->handle($actor, $target, $this->reason),
        };

        $message = __('portal.users.done.'.$this->pending);
        $this->cancel();
        session()->now('status', $message);
    }

    public function render(): View
    {
        $this->guard();

        $like = '%'.addcslashes(trim($this->search), '%_\\').'%';
        $users = User::query()
            ->with('platformRoleAssignments')
            ->when(trim($this->search) !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)))
            ->when(in_array($this->status, [User::STATUS_ACTIVE, User::STATUS_SUSPENDED], true), fn ($q) => $q->where('status', $this->status))
            ->orderBy('name')->orderBy('id')
            ->paginate(20);

        $staffRoles = SchoolMembership::query()->inForce()->with('school:id,name')
            ->whereIn('user_id', $users->pluck('id'))->get()->groupBy('user_id');

        return view('portal.users', [
            'users' => $users,
            'staffRoles' => $staffRoles,
            'actorId' => auth()->id(),
            'reasons' => match ($this->pending) {
                'two_factor' => UserAdministration::TWO_FACTOR_REASONS,
                '' => [],
                default => UserAdministration::SUSPEND_REASONS,
            },
            'target' => $this->targetId === '' ? null : User::query()->where('public_id', $this->targetId)->first(),
        ])->title(__('portal.users.title'));
    }

    private function guard(): void
    {
        $user = auth()->user();
        abort_unless($user !== null && $user->isActive() && $user->hasPlatformRole(PlatformRole::SuperAdmin, PlatformRole::PlatformAdmin), 403);
    }
}
