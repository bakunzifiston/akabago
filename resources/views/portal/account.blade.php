<div class="tone-bloom">
    <x-flash />
    <x-ui.page-header icon="user-round" tone="bloom">{{ __('portal.account.title') }}</x-ui.page-header>
    <p class="mt-2 max-w-2xl text-ink-muted">{{ __('portal.account.intro') }}</p>

    <div class="mt-8 grid gap-8 lg:grid-cols-2">
        <section class="h-fit surface p-6" aria-labelledby="acc-profile">
            <h2 id="acc-profile" class="text-xl">{{ __('portal.account.profile') }}</h2>
            <form wire:submit="saveProfile" class="mt-4 space-y-4">
                <x-form.field for="acc-name" :label="__('portal.staff.fields.name')"><x-form.input id="acc-name" wire:model="name" autocomplete="name" required /></x-form.field>
                <x-form.field for="acc-email" :label="__('portal.staff.fields.email')" :hint="__('portal.account.email_hint')"><x-form.input id="acc-email" value="{{ $email }}" disabled /></x-form.field>
                <x-form.field for="acc-locale" :label="__('portal.account.language')" :hint="__('portal.account.language_hint')">
                    <x-form.select id="acc-locale" wire:model="locale">@foreach ($languages as $code => $native)<option value="{{ $code }}">{{ $native }}</option>@endforeach</x-form.select>
                </x-form.field>
                <x-button type="submit">{{ __('portal.staff.save') }}</x-button>
            </form>
        </section>

        <section class="h-fit surface p-6" aria-labelledby="acc-password">
            <h2 id="acc-password" class="text-xl">{{ __('portal.account.password_title') }}</h2>
            <p class="mt-2 text-sm text-ink-muted">{{ __('portal.account.password_hint') }}</p>
            <form wire:submit="changePassword" class="mt-4 space-y-4">
                <x-form.field for="acc-current" :label="__('portal.account.current_password')"><x-form.input id="acc-current" type="password" wire:model="current_password" autocomplete="current-password" required /></x-form.field>
                <x-form.field for="acc-new" :label="__('auth.reset.new_password')" :hint="__('auth.reset.hint')"><x-form.input id="acc-new" type="password" wire:model="password" autocomplete="new-password" required /></x-form.field>
                <x-form.field for="acc-confirm" :label="__('auth.reset.confirm')"><x-form.input id="acc-confirm" type="password" wire:model="password_confirmation" autocomplete="new-password" required /></x-form.field>
                <x-button type="submit">{{ __('portal.account.change_password') }}</x-button>
            </form>
        </section>
    </div>
</div>
