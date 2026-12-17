<div class="tone-grow">
    <x-flash />
    <x-ui.page-header icon="shield-check" tone="grow">{{ __('portal.security.title') }}</x-ui.page-header>
    <p class="mt-2 max-w-3xl text-ink-muted">{{ __('portal.security.intro') }}</p>
    <div class="mt-4"><x-form.errors /></div>

    @if ($required && ! $enrolled)
        <p role="alert" class="mt-4 max-w-3xl rounded-card bg-sun-100 p-4 font-bold">{{ __('portal.security.required') }}</p>
    @endif

    <section class="mt-6 max-w-xl space-y-4 surface p-6" aria-labelledby="tf-h">
        <h2 id="tf-h" class="text-xl">{{ __('portal.security.app_title') }}</h2>

        @if ($enrolled)
            <p class="font-bold text-brand-800">{{ __('portal.security.state_on') }}</p>

            @if (count($codes))
                <div class="rounded-control bg-sun-100 p-4">
                    <p class="font-bold">{{ __('portal.security.codes_once') }}</p>
                    <ul class="mt-2 grid grid-cols-2 gap-1 font-mono text-sm">@foreach ($codes as $c)<li>{{ $c }}</li>@endforeach</ul>
                </div>
            @endif

            <x-form.field for="current_password" :label="__('portal.security.password')">
                <x-form.input id="current_password" type="password" wire:model="current_password" autocomplete="current-password" />
            </x-form.field>
            <div class="flex flex-wrap gap-3">
                <x-button type="button" wire:click="regenerate">{{ __('portal.security.new_codes') }}</x-button>
                @unless ($required)
                    <x-button type="button" wire:click="disable">{{ __('portal.security.disable') }}</x-button>
                @endunless
            </div>
        @elseif ($pending)
            <p>{{ __('portal.security.scan') }}</p>
            <div class="inline-block rounded-control bg-white p-3 ring-1 ring-ink/10" aria-label="{{ __('portal.security.qr') }}">{!! $qr !!}</div>
            <p class="text-sm text-ink-muted">{{ __('portal.security.manual') }} <span class="font-mono font-bold">{{ $secret }}</span></p>
            <form wire:submit="confirm" class="space-y-4">
                <x-form.field for="code" :label="__('portal.security.code')">
                    <x-form.input id="code" wire:model="code" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required />
                </x-form.field>
                <x-button type="submit">{{ __('portal.security.confirm') }}</x-button>
            </form>
        @else
            <p>{{ __('portal.security.state_off') }}</p>
            <x-form.field for="current_password" :label="__('portal.security.password')">
                <x-form.input id="current_password" type="password" wire:model="current_password" autocomplete="current-password" />
            </x-form.field>
            <x-button type="button" wire:click="enable">{{ __('portal.security.start') }}</x-button>
        @endif
    </section>
</div>
