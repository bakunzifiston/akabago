<x-layouts.auth :title="__('auth.reset.title')">
    <h1 class="text-3xl">{{ __('auth.reset.title') }}</h1>

    <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-5" data-loading-form novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        @if ($errors->any())
            <x-ui.alert>{{ $errors->first() }}</x-ui.alert>
        @endif

        <div>
            <label for="email" class="mb-1 block font-bold">{{ __('auth.fields.email') }}</label>
            <x-form.input id="email" name="email" type="email" :value="old('email', $request->query('email'))" required autocomplete="username" />
        </div>
        <div>
            <label for="password" class="mb-1 block font-bold">{{ __('auth.reset.new_password') }}</label>
            <x-form.password id="password" autocomplete="new-password" required />
            <p class="mt-1 text-sm text-ink-muted">{{ __('auth.reset.hint') }}</p>
        </div>
        <div>
            <label for="password_confirmation" class="mb-1 block font-bold">{{ __('auth.reset.confirm') }}</label>
            <x-form.password id="password_confirmation" autocomplete="new-password" required />
        </div>

        <x-ui.submit>{{ __('auth.reset.submit') }}</x-ui.submit>
    </form>
</x-layouts.auth>
