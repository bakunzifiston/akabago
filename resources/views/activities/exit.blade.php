<x-layouts.auth :title="__('activities.exit.title')">
    <h1 class="text-2xl">{{ __('activities.exit.title') }}</h1>
    <p class="mt-2 text-ink-muted">{{ __('activities.exit.intro') }}</p>

    <form method="POST" action="{{ route('learn.exit.verify') }}" class="mt-6 space-y-4">
        @csrf
        @error('pin')<p role="alert" class="rounded-control bg-coral-100 p-3 font-bold text-coral-700">{{ $message }}</p>@enderror
        <div>
            <label for="pin" class="mb-1 block font-bold">{{ __('activities.pin.label') }}</label>
            <x-form.input id="pin" name="pin" type="password" inputmode="numeric" autocomplete="off" maxlength="6" required autofocus />
        </div>
        <x-button type="submit" class="w-full">{{ __('activities.exit.button') }}</x-button>
    </form>
    <p class="mt-6 text-center"><a href="{{ route('learn.home') }}" class="font-bold text-brand-800 underline underline-offset-4">{{ __('activities.exit.back') }}</a></p>
</x-layouts.auth>
