<div>
    @if ($declined)
        <h1 class="text-2xl">{{ __('people.caregivers.declined_title') }}</h1>
        <p class="mt-3 text-ink-muted">{{ __('people.caregivers.declined_text') }}</p>
    @elseif (! $valid)
        <h1 class="text-2xl">{{ __('people.caregivers.invalid_title') }}</h1>
        <p class="mt-3 text-ink-muted">{{ __('people.caregivers.invalid') }}</p>
    @else
        <h1 class="text-2xl">{{ __('people.caregivers.accept_title') }}</h1>
        <p class="mt-3">{{ __('people.caregivers.accept_intro', ['name' => $inviter]) }}</p>

        <section class="mt-5 rounded-control bg-brand-50 p-4" aria-labelledby="access-h">
            <h2 id="access-h" class="text-base">{{ __('people.caregivers.you_can') }}</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
                @foreach (__('people.caregivers.can_list') as $line)<li>{{ $line }}</li>@endforeach
            </ul>
            <h2 class="mt-4 text-base">{{ __('people.caregivers.you_cannot') }}</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
                @foreach (__('people.caregivers.cannot_list') as $line)<li>{{ $line }}</li>@endforeach
            </ul>
            <p class="mt-3 text-sm text-ink-muted">{{ __('people.caregivers.no_name_yet') }}</p>
        </section>

        @if (! $notice)
            <p role="alert" class="mt-6 rounded-control bg-coral-100 p-4 font-bold text-coral-700">{{ __('people.consent.unavailable') }}</p>
        @else
            {{-- Shown before anything is asked of the adult, signed in or not. --}}
            <section aria-labelledby="notice-h" class="mt-6">
                <h2 id="notice-h" class="text-lg">{{ __('people.consent.notice_title') }}</h2>
                <p class="text-xs text-ink-muted">{{ __('people.consent.version', ['version' => $notice->version]) }}@if ($notice->status === 'draft') · <strong class="text-coral-700">{{ __('people.consent.draft_warning') }}</strong>@endif</p>
                <div tabindex="0" class="mt-2 max-h-56 overflow-y-auto whitespace-pre-line rounded-control bg-cream p-4 text-sm ring-1 ring-ink/10" aria-label="{{ __('people.consent.notice_title') }}">{{ $notice->body }}</div>
            </section>
        @endif

        @if (! $notice)
            {{-- nothing can be accepted without a notice to show --}}
        @elseif (! $signedIn)
            <form wire:submit="createAccount" class="mt-6 space-y-4">
                <h2 class="text-lg">{{ __('people.invitation.step_account') }}</h2>
                <x-form.field for="name" :label="__('people.invitation.your_name')"><x-form.input id="name" wire:model="name" autocomplete="name" required /></x-form.field>
                <x-form.field for="password" :label="__('auth.reset.new_password')" :hint="__('auth.reset.hint')"><x-form.input id="password" type="password" wire:model="password" autocomplete="new-password" required /></x-form.field>
                <x-form.field for="password_confirmation" :label="__('auth.reset.confirm')"><x-form.input id="password_confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" required /></x-form.field>
                <x-button type="submit" class="w-full">{{ __('people.invitation.continue') }}</x-button>
            </form>
        @elseif (! $rightAccount)
            <p role="alert" class="mt-6 rounded-control bg-coral-100 p-4 font-bold text-coral-700">{{ __('people.caregivers.wrong_account') }}</p>
        @else
            @error('invitation')<p role="alert" class="mt-4 font-bold text-coral-700">{{ $message }}</p>@enderror
            <div class="mt-6 space-y-3">
                <label class="flex items-start gap-3 rounded-control bg-brand-50 p-3">
                    <input type="checkbox" wire:model="acknowledge" class="mt-1 size-5 shrink-0 rounded border-ink/40 text-brand-700">
                    <span class="font-bold">{{ __('people.caregivers.acknowledge') }}</span>
                </label>
                @error('acknowledge')<p role="alert" class="font-bold text-coral-700">{{ $message }}</p>@enderror
                <x-button type="button" class="w-full" wire:click="accept">{{ __('people.caregivers.accept') }}</x-button>
            </div>
        @endif

        <p class="mt-4 text-center"><button type="button" wire:click="decline" class="font-bold text-coral-700 underline underline-offset-4">{{ __('people.caregivers.decline') }}</button></p>
    @endif
</div>
