<?php

declare(strict_types=1);

namespace App\Modules\People\Livewire;

use App\Modules\Identity\Models\User;
use App\Modules\People\Actions\ActivateLearner;
use App\Modules\People\Actions\DeclineInvitation;
use App\Modules\People\Enums\Relationship;
use App\Modules\People\Services\ConsentService;
use App\Modules\People\Services\InvitationResolver;
use App\Modules\Schools\Models\School;
use App\Modules\Schools\Models\SchoolClass;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Public page opened from the invitation email. The guardian sees ONLY the school and class name, then
 * (1) signs in or creates an account, (2) reads the privacy notice, (3) enters their child's details and
 * ticks each consent. Declining erases the invitation.
 */
#[Layout('components.layouts.auth')]
final class AcceptInvitationPage extends Component
{
    #[Locked]
    public string $token = '';

    public string $name = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $display_name = '';

    public string $birth_year = '';

    public string $birth_month = '';

    public string $relationship = '';

    public bool $consent_learner_profile = false;

    public bool $consent_school_enrolment = false;

    public bool $declined = false;

    public function mount(string $token, InvitationResolver $invitations): void
    {
        $this->token = $token;
        $invitation = $invitations->findOpen($token);

        // An existing account must sign in first, then come straight back to this page.
        if ($invitation !== null && ! Auth::check() && User::query()->where('email', $invitation->guardian_email)->exists()) {
            session()->put('url.intended', url()->current());
            session()->flash('status', __('people.invitation.sign_in_first'));

            $this->redirectRoute('login');
        }
    }

    public function createAccount(InvitationResolver $invitations): void
    {
        $invitation = $invitations->findOpen($this->token);
        abort_if($invitation === null || Auth::check(), 404);

        $data = Validator::make(
            ['name' => $this->name, 'password' => $this->password, 'password_confirmation' => $this->password_confirmation],
            ['name' => ['required', 'string', 'max:255'], 'password' => ['required', 'confirmed', Password::default()]],
        )->validate();

        // The address is the one the invitation was sent to: following the link proves control of it.
        $email = (string) $invitation->guardian_email;
        abort_if(User::query()->where('email', $email)->exists(), 409);

        $user = User::query()->create(['name' => $data['name'], 'email' => $email, 'password' => $data['password']]);
        $user->forceFill(['email_verified_at' => now()])->save();

        Auth::login($user);
        session()->regenerate();
        $this->reset('password', 'password_confirmation');
    }

    public function activate(ActivateLearner $action): mixed
    {
        abort_unless(Auth::check(), 403);

        $learner = $action->handle(Auth::user(), $this->token, [
            'display_name' => $this->display_name,
            'birth_year' => $this->birth_year === '' ? null : $this->birth_year,
            'birth_month' => $this->birth_month === '' ? null : $this->birth_month,
            'relationship' => $this->relationship,
            'consent_learner_profile' => $this->consent_learner_profile,
            'consent_school_enrolment' => $this->consent_school_enrolment,
        ]);

        return redirect()->route('people.child', $learner->public_id);
    }

    public function decline(DeclineInvitation $action): void
    {
        $action->handle($this->token);
        $this->declined = true;
    }

    public function render(InvitationResolver $invitations, ConsentService $consent): View
    {
        $invitation = $invitations->findOpen($this->token);

        $school = $invitation === null ? null : School::query()->find($invitation->school_id);
        $class = $invitation === null ? null : app(CurrentSchool::class)->runAs(
            $invitation->school_id,
            fn () => SchoolClass::query()->find($invitation->school_class_id),
        );

        return view('people.accept-invitation', [
            'valid' => $invitation !== null && $school !== null && $class !== null,
            'schoolName' => $school?->name,
            'className' => $class?->name,
            'notice' => $invitation === null ? null : $consent->currentNotice(app()->getLocale()),
            'relationships' => Relationship::cases(),
            'signedIn' => Auth::check(),
        ])->title(__('people.invitation.title'));
    }
}
