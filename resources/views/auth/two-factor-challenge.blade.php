<x-layouts.auth :title="__('auth.two_factor.title')">
    <h1 class="text-2xl">{{ __('auth.two_factor.title') }}</h1>
    <p class="mt-2 text-ink-muted">{{ __('auth.two_factor.intro') }}</p>

    <form method="POST" action="{{ route('two-factor.login.store') }}" class="mt-6 space-y-5">
        @csrf
        @if ($errors->any())
            <div role="alert" class="rounded-control bg-coral-100 p-3 font-bold text-coral-700">{{ $errors->first() }}</div>
        @endif
        <div>
            <label for="code" class="mb-1 block font-bold">{{ __('auth.two_factor.code') }}</label>
            <x-form.input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" autofocus />
        </div>
        <details class="rounded-control bg-white p-3 ring-1 ring-ink/10">
            <summary class="cursor-pointer font-bold">{{ __('auth.two_factor.use_recovery') }}</summary>
            <div class="mt-3">
                <label for="recovery_code" class="mb-1 block font-bold">{{ __('auth.two_factor.recovery_code') }}</label>
                <x-form.input id="recovery_code" name="recovery_code" type="text" autocomplete="off" />
            </div>
        </details>
        <x-button type="submit" class="w-full">{{ __('auth.two_factor.submit') }}</x-button>
    </form>
    <p class="mt-6 text-center"><a href="{{ route('login') }}" class="font-bold text-brand-800 underline underline-offset-4">{{ __('auth.back_to_login') }}</a></p>
</x-layouts.auth>
