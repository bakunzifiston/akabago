<?php

declare(strict_types=1);

namespace App\Modules\Portal\Livewire;

use App\Modules\Portal\Services\TwoFactorRequirement;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Set up, check, and (where allowed) switch off the authenticator app. Every change needs the account password. */
#[Layout('components.layouts.portal')]
final class SecurityPage extends Component
{
    public string $current_password = '';

    public string $code = '';

    /** Recovery codes are shown only right after they are made, never again. */
    public bool $showCodes = false;

    public function enable(EnableTwoFactorAuthentication $enable): void
    {
        $this->checkPassword();
        $enable(auth()->user(), true);
        $this->afterChange();
    }

    public function confirm(ConfirmTwoFactorAuthentication $confirm): void
    {
        $this->throttle('code');
        $confirm(auth()->user(), $this->code);
        $this->reset('code');
        $this->showCodes = true;
        session()->now('status', __('portal.security.enabled'));
    }

    public function regenerate(GenerateNewRecoveryCodes $generate, TwoFactorRequirement $requirement): void
    {
        $this->checkPassword();
        abort_unless($requirement->enrolled(auth()->user()), 403);
        $generate(auth()->user());
        $this->afterChange();
        $this->showCodes = true;
    }

    public function disable(DisableTwoFactorAuthentication $disable, TwoFactorRequirement $requirement): void
    {
        $this->checkPassword();

        if ($requirement->requiredFor(auth()->user())) {
            throw ValidationException::withMessages(['current_password' => __('portal.security.cannot_disable')]);
        }

        $disable(auth()->user());
        $this->afterChange();
        session()->now('status', __('portal.security.disabled'));
    }

    public function render(TwoFactorRequirement $requirement): View
    {
        $user = auth()->user()->fresh();
        $pending = $user->two_factor_secret !== null && $user->two_factor_confirmed_at === null;

        return view('portal.security', [
            'enrolled' => $requirement->enrolled($user),
            'pending' => $pending,
            'required' => $requirement->requiredFor($user),
            'qr' => $pending ? $user->twoFactorQrCodeSvg() : null,
            'secret' => $pending ? decrypt($user->two_factor_secret) : null,
            'codes' => $this->showCodes && $requirement->enrolled($user) ? $user->recoveryCodes() : [],
        ]);
    }

    private function checkPassword(): void
    {
        $this->throttle('password');

        if (! Hash::check($this->current_password, (string) auth()->user()->password)) {
            throw ValidationException::withMessages(['current_password' => __('auth.password')]);
        }
    }

    private function throttle(string $what): void
    {
        $key = "security-{$what}:".auth()->id();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([$what === 'code' ? 'code' : 'current_password' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)])]);
        }

        RateLimiter::hit($key, 60);
    }

    private function afterChange(): void
    {
        $this->reset('current_password', 'code');
        $this->resetValidation();
    }
}
