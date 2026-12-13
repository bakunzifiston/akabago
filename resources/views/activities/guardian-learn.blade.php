<div>
    <x-flash />
    <h1 class="text-3xl">{{ __('activities.learn.title') }}</h1>
    <p class="mt-2 max-w-3xl text-ink-muted">{{ __('activities.learn.intro') }}</p>
    <div class="mt-4"><x-form.errors /></div>

    @if (! $hasPin)
        <form wire:submit="setPin" class="mt-6 max-w-md space-y-4 rounded-card bg-white p-6 shadow-soft ring-1 ring-ink/5">
            <h2 class="text-xl">{{ __('activities.pin.set_title') }}</h2>
            <p class="text-sm text-ink-muted">{{ __('activities.pin.set_text') }}</p>
            <x-form.field for="current_password" :label="__('activities.pin.password')"><x-form.input id="current_password" type="password" wire:model="current_password" autocomplete="current-password" required /></x-form.field>
            <x-form.field for="pin" :label="__('activities.pin.new')" :hint="__('activities.pin.format')"><x-form.input id="pin" type="password" inputmode="numeric" maxlength="6" wire:model="pin" autocomplete="off" required /></x-form.field>
            <x-form.field for="pin_confirmation" :label="__('activities.pin.confirm')"><x-form.input id="pin_confirmation" type="password" inputmode="numeric" maxlength="6" wire:model="pin_confirmation" autocomplete="off" required /></x-form.field>
            <x-button type="submit">{{ __('activities.pin.save') }}</x-button>
        </form>
    @else
        @if ($children->isEmpty())
            <p class="mt-6 rounded-card bg-white p-6 text-ink-muted ring-1 ring-ink/5">{{ __('activities.learn.no_children') }}</p>
        @elseif ($languages->isEmpty())
            <p class="mt-6 rounded-card bg-sun-100 p-6">{{ __('activities.learn.no_languages') }}</p>
        @else
            <form wire:submit="start" class="mt-6 max-w-md space-y-4 rounded-card bg-white p-6 shadow-soft ring-1 ring-ink/5">
                <x-form.field for="learner" :label="__('activities.learn.child')">
                    <x-form.select id="learner" wire:model="learner" required><option value="">{{ __('portal.select') }}</option>@foreach ($children as $c)<option value="{{ $c->public_id }}">{{ $c->display_name }}</option>@endforeach</x-form.select>
                </x-form.field>
                <x-form.field for="locale" :label="__('activities.learn.language')" :hint="__('activities.learn.language_hint')">
                    <x-form.select id="locale" wire:model="locale" required><option value="">{{ __('portal.select') }}</option>@foreach ($languages as $l)<option value="{{ $l->code }}">{{ $l->name_native }}</option>@endforeach</x-form.select>
                </x-form.field>
                <x-button type="submit" class="w-full">{{ __('activities.learn.start') }}</x-button>
                <p class="text-sm text-ink-muted">{{ __('activities.learn.how_to_leave') }}</p>
            </form>
        @endif
    @endif
</div>
