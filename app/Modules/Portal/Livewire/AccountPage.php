<?php

declare(strict_types=1);

namespace App\Modules\Portal\Livewire;

use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Locale\LanguageRegistry;
use App\Support\Locale\LanguageRole;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Every signed-in person: their own name, their interface language, and their password. Never anyone else's.
 * The email address is the sign-in and is changed by an administrator, not here.
 */
#[Layout('components.layouts.portal')]
final class AccountPage extends Component
{
    public string $name = '';

    public string $locale = '';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $user = $this->user();
        $this->name = $user->name;
        $this->locale = (string) ($user->locale ?? app()->getLocale());
    }

    public function saveProfile(LanguageRegistry $languages, AuditLogger $audit): void
    {
        $this->resetValidation();
        $user = $this->user();
        $codes = $languages->codes(LanguageRole::Interface);

        $data = Validator::make(['name' => trim($this->name), 'locale' => $this->locale], [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'locale' => ['required', 'in:'.implode(',', $codes)],
        ])->validate();

        $user->fill(['name' => $data['name'], 'locale' => $data['locale']]);
        $changed = array_keys($user->getDirty());

        if ($changed !== []) {
            $user->save();
            $audit->record('account.updated', $user, actorUserId: $user->id, changes: ['fields' => $changed]);
        }

        session()->now('status', __('portal.account.saved'));
    }

    public function changePassword(AuditLogger $audit): void
    {
        $this->resetValidation();
        $user = $this->user();
        $key = 'account-password:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['current_password' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)])]);
        }

        Validator::make(
            ['current_password' => $this->current_password, 'password' => $this->password, 'password_confirmation' => $this->password_confirmation],
            ['current_password' => ['required'], 'password' => ['required', 'confirmed', Password::default(), 'different:current_password']],
        )->validate();

        if (! Hash::check($this->current_password, $user->password)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['current_password' => __('portal.users.password_wrong')]);
        }

        RateLimiter::clear($key);
        $user->forceFill(['password' => $this->password])->save();

        // A new password signs the person out everywhere else (a stolen session stops working), but not on this device.
        $user->forceFill(['remember_token' => str()->random(60)])->save();
        if (config('session.driver') === 'database') {
            DB::table((string) config('session.table', 'sessions'))->where('user_id', $user->id)->where('id', '!=', session()->getId())->delete();
        }

        $audit->record('account.password_changed', $user, actorUserId: $user->id);
        $this->reset('current_password', 'password', 'password_confirmation');
        session()->now('status', __('portal.account.password_changed'));
    }

    public function render(LanguageRegistry $languages): View
    {
        return view('portal.account', [
            'email' => $this->user()->email,
            'languages' => collect($languages->codes(LanguageRole::Interface))->mapWithKeys(fn (string $c): array => [$c => $languages->nativeName($c)])->all(),
        ])->title(__('portal.account.title'));
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_if($user === null, 401);

        return $user;
    }
}
