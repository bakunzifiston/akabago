<x-layouts.auth :title="__('auth.confirm.title')">
    <h1 class="text-3xl">{{ __('auth.confirm.title') }}</h1>
    <form method="POST" action="{{ route('password.confirm.store') }}" class="mt-6 space-y-5" data-loading-form novalidate>
        @csrf
        @if ($errors->any())
            <x-ui.alert>{{ $errors->first() }}</x-ui.alert>
        @endif
        <div>
            <label for="password" class="mb-1 block font-bold">{{ __('auth.fields.password') }}</label>
            <x-form.password id="password" required autofocus />
        </div>
        <x-ui.submit>{{ __('auth.confirm.submit') }}</x-ui.submit>
    </form>
</x-layouts.auth>
