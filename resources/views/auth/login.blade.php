<x-layouts.auth :title="__('auth.login.title')">
    <h1 class="text-2xl">{{ __('auth.login.title') }}</h1>

    <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-5">
        @csrf

        @if ($errors->any())
            <div role="alert" class="rounded-control bg-coral-100 p-3 font-bold text-coral-700">{{ $errors->first() }}</div>
        @endif

        <div>
            <label for="email" class="mb-1 block font-bold">{{ __('auth.fields.email') }}</label>
            <x-form.input id="email" name="email" type="email" :value="old('email')" required autofocus autocomplete="username" />
        </div>
        <div>
            <label for="password" class="mb-1 block font-bold">{{ __('auth.fields.password') }}</label>
            <x-form.input id="password" name="password" type="password" required autocomplete="current-password" />
        </div>
        <label class="flex min-h-11 items-center gap-3 font-bold">
            <input type="checkbox" name="remember" class="size-5 rounded border-ink/40 text-brand-700">
            {{ __('auth.login.remember') }}
        </label>

        <x-button type="submit" class="w-full">{{ __('auth.login.submit') }}</x-button>
    </form>

    <p class="mt-6 text-center"><a href="{{ route('password.request') }}" class="font-bold text-brand-800 underline underline-offset-4">{{ __('auth.login.forgot') }}</a></p>
</x-layouts.auth>
