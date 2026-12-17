<x-layouts.auth :title="__('auth.confirm.title')">
    <h1 class="text-2xl">{{ __('auth.confirm.title') }}</h1>
    <form method="POST" action="{{ route('password.confirm.store') }}" class="mt-6 space-y-5">
        @csrf
        @if ($errors->any())
            <div role="alert" class="rounded-control bg-coral-100 p-3 font-bold text-coral-700">{{ $errors->first() }}</div>
        @endif
        <div>
            <label for="password" class="mb-1 block font-bold">{{ __('auth.fields.password') }}</label>
            <x-form.input id="password" name="password" type="password" required autofocus autocomplete="current-password" />
        </div>
        <x-button type="submit" class="w-full">{{ __('auth.confirm.submit') }}</x-button>
    </form>
</x-layouts.auth>
