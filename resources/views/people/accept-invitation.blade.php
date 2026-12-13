<div>
    @if ($declined)
        <h1 class="text-2xl">{{ __('people.invitation.declined_title') }}</h1>
        <p class="mt-3 text-ink-muted">{{ __('people.invitation.declined_text') }}</p>
    @elseif (! $valid)
        <h1 class="text-2xl">{{ __('people.invitation.invalid_title') }}</h1>
        <p class="mt-3 text-ink-muted">{{ __('people.invitation.invalid') }}</p>
    @else
        <h1 class="text-2xl">{{ __('people.invitation.title') }}</h1>
        <p class="mt-3">{{ __('people.invitation.intro', ['school' => $schoolName, 'class' => $className]) }}</p>
        <p class="mt-2 rounded-control bg-brand-50 p-3 text-sm">{{ __('people.invitation.no_child_info') }}</p>

        @if (! $notice)
            <p role="alert" class="mt-6 rounded-control bg-coral-100 p-4 font-bold text-coral-700">{{ __('people.consent.unavailable') }}</p>
        @else
            {{-- The notice is shown before anything is asked of the guardian, signed in or not. --}}
            <section aria-labelledby="notice-h" class="mt-6">
                <h2 id="notice-h" class="text-lg">{{ __('people.consent.notice_title') }}</h2>
                <p class="text-xs text-ink-muted">{{ __('people.consent.version', ['version' => $notice->version]) }}@if ($notice->status === 'draft') · <strong class="text-coral-700">{{ __('people.consent.draft_warning') }}</strong>@endif</p>
                <div tabindex="0" class="mt-2 max-h-56 overflow-y-auto whitespace-pre-line rounded-control bg-cream p-4 text-sm ring-1 ring-ink/10" aria-label="{{ __('people.consent.notice_title') }}">{{ $notice->body }}</div>
            </section>
        @endif

        @if ($notice && ! $signedIn)
            {{-- Step 1: create the account (existing accounts were sent to sign in before reaching this page) --}}
            <form wire:submit="createAccount" class="mt-6 space-y-4">
                <h2 class="text-lg">{{ __('people.invitation.step_account') }}</h2>
                <x-form.field for="name" :label="__('people.invitation.your_name')"><x-form.input id="name" wire:model="name" autocomplete="name" required /></x-form.field>
                <x-form.field for="password" :label="__('auth.reset.new_password')" :hint="__('auth.reset.hint')"><x-form.input id="password" type="password" wire:model="password" autocomplete="new-password" required /></x-form.field>
                <x-form.field for="password_confirmation" :label="__('auth.reset.confirm')"><x-form.input id="password_confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" required /></x-form.field>
                <x-button type="submit" class="w-full">{{ __('people.invitation.continue') }}</x-button>
            </form>
            <p class="mt-4 text-center"><button type="button" wire:click="decline" class="font-bold text-coral-700 underline underline-offset-4">{{ __('people.invitation.decline') }}</button></p>
        @elseif ($notice)
            {{-- Step 2: enter the child's details and give each consent (the notice is shown above) --}}
            <form wire:submit="activate" class="mt-6 space-y-5">

                <section aria-labelledby="child-h" class="space-y-4">
                    <h2 id="child-h" class="text-lg">{{ __('people.invitation.step_child') }}</h2>
                    <p class="text-sm text-ink-muted">{{ __('people.invitation.child_hint') }}</p>
                    <x-form.field for="display_name" :label="__('people.fields.display_name')" :hint="__('people.fields.display_name_hint')"><x-form.input id="display_name" wire:model="display_name" required maxlength="100" /></x-form.field>
                    <div class="grid grid-cols-2 gap-3">
                        <x-form.field for="birth_year" :label="__('people.fields.birth_year')"><x-form.input id="birth_year" type="number" wire:model="birth_year" /></x-form.field>
                        <x-form.field for="birth_month" :label="__('people.fields.birth_month')"><x-form.input id="birth_month" type="number" min="1" max="12" wire:model="birth_month" /></x-form.field>
                    </div>
                    <p class="text-xs text-ink-muted">{{ __('people.fields.birth_hint') }}</p>
                    <x-form.field for="relationship" :label="__('people.fields.relationship')">
                        <x-form.select id="relationship" wire:model="relationship" required>
                            <option value="">{{ __('portal.select') }}</option>
                            @foreach ($relationships as $r)<option value="{{ $r->value }}">{{ __('people.relationships.'.$r->value) }}</option>@endforeach
                        </x-form.select>
                    </x-form.field>
                </section>

                <fieldset class="space-y-3 rounded-control bg-brand-50 p-4">
                    <legend class="px-1 font-extrabold">{{ __('people.consent.title') }}</legend>
                    <label class="flex items-start gap-3"><input type="checkbox" wire:model="consent_learner_profile" class="mt-1 size-5 shrink-0 rounded border-ink/40 text-brand-700"><span>{{ __('people.consent.learner_profile') }}</span></label>
                    @error('consent_learner_profile')<p class="text-sm font-bold text-coral-700" role="alert">{{ __('people.consent.required') }}</p>@enderror
                    <label class="flex items-start gap-3"><input type="checkbox" wire:model="consent_school_enrolment" class="mt-1 size-5 shrink-0 rounded border-ink/40 text-brand-700"><span>{{ __('people.consent.school_enrolment', ['school' => $schoolName, 'class' => $className]) }}</span></label>
                    @error('consent_school_enrolment')<p class="text-sm font-bold text-coral-700" role="alert">{{ __('people.consent.required') }}</p>@enderror
                    <p class="text-sm text-ink-muted">{{ __('people.consent.withdraw_anytime') }}</p>
                </fieldset>

                @error('invitation')<p class="font-bold text-coral-700" role="alert">{{ $message }}</p>@enderror
                @error('consent')<p class="font-bold text-coral-700" role="alert">{{ $message }}</p>@enderror

                <x-button type="submit" class="w-full">{{ __('people.invitation.submit') }}</x-button>
            </form>
            <p class="mt-4 text-center"><button type="button" wire:click="decline" class="font-bold text-coral-700 underline underline-offset-4">{{ __('people.invitation.decline') }}</button></p>
        @endif
    @endif
</div>
