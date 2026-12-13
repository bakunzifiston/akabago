<x-layouts.auth :title="__('auth.forgot.title')">
    <h1 class="text-2xl">{{ __('auth.forgot.title') }}</h1>
    <p class="mt-2 text-ink-muted">{{ __('auth.forgot.intro') }}</p>

    @if (session('status'))
        <div role="status" class="mt-4 rounded-control bg-brand-100 p-3 font-bold text-brand-900">{{ __('auth.forgot.sent') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5">
        @csrf
        <div>
            <label for="email" class="mb-1 block font-bold">{{ __('auth.fields.email') }}</label>
            <x-form.input id="email" name="email" type="email" :value="old('email')" required autofocus autocomplete="username" />
            @error('email')<p class="mt-1 text-sm font-bold text-coral-700" role="alert">{{ $message }}</p>@enderror
        </div>
        <x-button type="submit" class="w-full">{{ __('auth.forgot.submit') }}</x-button>
    </form>

    <p class="mt-6 text-center"><a href="{{ route('login') }}" class="font-bold text-brand-800 underline underline-offset-4">{{ __('auth.back_to_login') }}</a></p>
</x-layouts.auth>
