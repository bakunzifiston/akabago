<?php

declare(strict_types=1);

namespace App\Modules\People\Livewire;

use App\Modules\Identity\Models\User;
use App\Modules\People\Actions\AcceptCaregiverInvitation;
use App\Modules\People\Models\CaregiverInvitation;
use App\Modules\People\Services\ConsentService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Opened from the invitation email. Shows only who invited the person and exactly what access they would get:
 * never the child's name (that appears only after accepting). Someone with an existing account signs in first;
 * a new person creates an account with the invited address. The signed-in address must match the invitation.
 */
#[Layout('components.layouts.auth')]
final class AcceptCaregiverInvitationPage extends Component
{
    #[Locked]
    public string $token = '';

    public string $name = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $acknowledge = false;

    public bool $declined = false;

    public function mount(string $token): void
    {
        $this->token = $token;
        $invitation = AcceptCaregiverInvitation::find($token);

        if ($invitation !== null && ! Auth::check() && User::query()->where('email', $invitation->email)->exists()) {
            session()->put('url.intended', url()->current());
            session()->flash('status', __('people.invitation.sign_in_first'));

            $this->redirectRoute('login');
        }
    }

    public function createAccount(): void
    {
        $invitation = AcceptCaregiverInvitation::find($this->token);
        abort_if($invitation === null || Auth::check(), 404);

        $data = Validator::make(
            ['name' => $this->name, 'password' => $this->password, 'password_confirmation' => $this->password_confirmation],
            ['name' => ['required', 'string', 'max:255'], 'password' => ['required', 'confirmed', Password::default()]],
        )->validate();

        $email = (string) $invitation->email;
        abort_if(User::query()->where('email', $email)->exists(), 409);

        $user = User::query()->create(['name' => $data['name'], 'email' => $email, 'password' => $data['password']]);
        $user->forceFill(['email_verified_at' => now()])->save();

        Auth::login($user);
        session()->regenerate();
        $this->reset('password', 'password_confirmation');
    }

    public function accept(AcceptCaregiverInvitation $action): mixed
    {
        abort_unless(Auth::check(), 403);

        $learner = $action->handle(Auth::user(), $this->token, $this->acknowledge);

        return redirect()->route('people.child', $learner->public_id);
    }

    public function decline(): void
    {
        $invitation = AcceptCaregiverInvitation::find($this->token);
        $invitation?->close(CaregiverInvitation::STATUS_DECLINED);
        $this->declined = true;
    }

    public function render(ConsentService $consent): View
    {
        $invitation = AcceptCaregiverInvitation::find($this->token);

        return view('people.accept-caregiver', [
            'valid' => $invitation !== null,
            'inviter' => $invitation?->invitedBy->name,
            'signedIn' => Auth::check(),
            'notice' => $invitation === null ? null : $consent->currentNotice(app()->getLocale()),
            'rightAccount' => $invitation !== null && Auth::check() && hash_equals($invitation->email_hash, CaregiverInvitation::hashEmail((string) Auth::user()?->email)),
        ])->title(__('people.caregivers.accept_title'));
    }
}
