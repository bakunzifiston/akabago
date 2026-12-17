<x-layouts.auth :title="__('auth.two_factor.title')">
    <h1 class="text-3xl">{{ __('auth.two_factor.title') }}</h1>
    <p class="mt-2 text-ink-muted">{{ __('auth.two_factor.intro') }}</p>

    <form method="POST" action="{{ route('two-factor.login.store') }}" class="mt-6 space-y-5" data-loading-form novalidate>
        @csrf
        @if ($errors->any())
            <x-ui.alert>{{ $errors->first() }}</x-ui.alert>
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
        <x-ui.submit>{{ __('auth.two_factor.submit') }}</x-ui.submit>
    </form>
    <p class="mt-6"><a href="{{ route('login') }}" class="inline-flex min-h-11 items-center gap-2 font-bold text-brand-700 hover:underline"><x-icon name="chevron-left" class="size-4" />{{ __('auth.back_to_login') }}</a></p>
</x-layouts.auth>
