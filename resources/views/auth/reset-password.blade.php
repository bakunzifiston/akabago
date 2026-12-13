<x-layouts.auth :title="__('auth.reset.title')">
    <h1 class="text-2xl">{{ __('auth.reset.title') }}</h1>

    <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        @if ($errors->any())
            <div role="alert" class="rounded-control bg-coral-100 p-3 font-bold text-coral-700">{{ $errors->first() }}</div>
        @endif

        <div>
            <label for="email" class="mb-1 block font-bold">{{ __('auth.fields.email') }}</label>
            <x-form.input id="email" name="email" type="email" :value="old('email', $request->query('email'))" required autocomplete="username" />
        </div>
        <div>
            <label for="password" class="mb-1 block font-bold">{{ __('auth.reset.new_password') }}</label>
            <x-form.input id="password" name="password" type="password" required autocomplete="new-password" />
            <p class="mt-1 text-sm text-ink-muted">{{ __('auth.reset.hint') }}</p>
        </div>
        <div>
            <label for="password_confirmation" class="mb-1 block font-bold">{{ __('auth.reset.confirm') }}</label>
            <x-form.input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" />
        </div>

        <x-button type="submit" class="w-full">{{ __('auth.reset.submit') }}</x-button>
    </form>
</x-layouts.auth>
