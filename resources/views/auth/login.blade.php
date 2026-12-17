<x-layouts.auth :title="__('auth.login.title')">
    <h1 class="text-3xl">{{ __('auth.login.welcome') }}</h1>
    <p class="mt-2 text-ink-muted">{{ __('auth.login.subtitle') }}</p>

    <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5" data-loading-form novalidate>
        @csrf

        @if ($errors->any())
            <x-ui.alert id="login-error">{{ $errors->first() }}</x-ui.alert>
        @endif

        <div>
            <label for="email" class="mb-1 block font-bold">{{ __('auth.fields.email') }}</label>
            <x-form.input id="email" name="email" type="email" :value="old('email')" required autofocus autocomplete="username" inputmode="email"
                          :aria-invalid="$errors->any() ? 'true' : null" :aria-describedby="$errors->any() ? 'login-error' : null" class="aria-[invalid=true]:ring-coral-500" />
        </div>
        <div>
            <div class="mb-1 flex items-center justify-between gap-3">
                <label for="password" class="block font-bold">{{ __('auth.fields.password') }}</label>
                <a href="{{ route('password.request') }}" class="inline-flex min-h-11 items-center text-sm font-bold text-brand-700 hover:underline">{{ __('auth.login.forgot') }}</a>
            </div>
            <x-form.password id="password" :invalid="$errors->any()" :describedby="$errors->any() ? 'login-error' : null" />
        </div>
        <label class="flex min-h-11 cursor-pointer items-center gap-3 font-bold">
            <input type="checkbox" name="remember" class="size-5 rounded border-ink/40 text-brand-700">
            {{ __('auth.login.remember') }}
        </label>

        <x-ui.submit>{{ __('auth.login.submit') }}</x-ui.submit>
    </form>

    <p class="mt-8 flex items-start gap-2 rounded-card bg-surface p-4 text-sm text-ink-muted"><x-icon name="lock-keyhole" class="mt-0.5 size-4 shrink-0" />{{ __('auth.login.secure_note') }}</p>
</x-layouts.auth>
