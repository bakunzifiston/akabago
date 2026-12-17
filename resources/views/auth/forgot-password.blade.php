<x-layouts.auth :title="__('auth.forgot.title')">
    <h1 class="text-3xl">{{ __('auth.forgot.title') }}</h1>
    <p class="mt-2 text-ink-muted">{{ __('auth.forgot.intro') }}</p>

    @if (session('status'))
        <x-ui.alert tone="success" class="mt-6">{{ __('auth.forgot.sent') }}</x-ui.alert>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5" data-loading-form novalidate>
        @csrf
        <div>
            <label for="email" class="mb-1 block font-bold">{{ __('auth.fields.email') }}</label>
            <x-form.input id="email" name="email" type="email" :value="old('email')" required autofocus autocomplete="username" />
            @error('email')<p class="mt-2 flex items-center gap-2 text-sm font-bold text-coral-700" role="alert"><x-icon name="circle-alert" class="size-4" />{{ $message }}</p>@enderror
        </div>
        <x-ui.submit>{{ __('auth.forgot.submit') }}</x-ui.submit>
    </form>

    <p class="mt-6"><a href="{{ route('login') }}" class="inline-flex min-h-11 items-center gap-2 font-bold text-brand-700 hover:underline"><x-icon name="chevron-left" class="size-4" />{{ __('auth.back_to_login') }}</a></p>
</x-layouts.auth>
