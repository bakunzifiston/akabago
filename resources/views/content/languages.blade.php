<div>
    <x-flash />
    <h1 class="text-3xl">{{ __('content.languages.title') }}</h1>
    <p class="mt-2 max-w-3xl text-ink-muted">{{ __('content.languages.intro') }}</p>
    <div class="mt-4"><x-form.errors /></div>

    <div class="mt-6 overflow-x-auto rounded-card bg-white shadow-soft ring-1 ring-ink/5">
        <table class="w-full text-left">
            <caption class="sr-only">{{ __('content.languages.title') }}</caption>
            <thead class="border-b border-ink/10 text-sm"><tr>
                <th scope="col" class="p-4">{{ __('content.languages.language') }}</th>
                <th scope="col" class="p-4">{{ __('content.languages.interface') }}</th>
                <th scope="col" class="p-4">{{ __('content.languages.content') }}</th>
                <th scope="col" class="p-4">{{ __('content.languages.instruction') }}</th>
                <th scope="col" class="p-4">{{ __('content.languages.audio') }}</th>
            </tr></thead>
            <tbody>
                @foreach ($languages as $l)
                    <tr class="border-b border-ink/5" wire:key="lang-{{ $l->id }}">
                        <th scope="row" class="p-4 font-extrabold">{{ $l->name_native }} <span class="text-sm font-bold text-ink-muted">({{ $l->code }})</span></th>
                        <td class="p-4">{{ $l->is_ui_language ? __('content.languages.yes') : __('content.languages.no') }}</td>
                        @foreach (['content', 'instruction', 'audio'] as $flag)
                            @php $on = $l->{'is_'.$flag.'_language'}; @endphp
                            <td class="p-4">
                                <button type="button" wire:click="toggle({{ $l->id }}, '{{ $flag }}')" aria-pressed="{{ $on ? 'true' : 'false' }}"
                                    @class(['min-h-10 rounded-full px-4 text-sm font-extrabold', 'bg-brand-700 text-white' => $on, 'bg-white ring-2 ring-inset ring-ink/25' => ! $on])>
                                    {{ $on ? __('content.languages.enabled') : __('content.languages.disabled') }}
                                </button>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <form wire:submit="add" class="mt-8 max-w-md space-y-3 rounded-card bg-white p-5 shadow-soft ring-1 ring-ink/5">
        <h2 class="text-lg">{{ __('content.languages.add') }}</h2>
        <x-form.field for="new_code" :label="__('content.languages.code')" :hint="__('content.languages.code_hint')"><x-form.input id="new_code" wire:model="new_code" required maxlength="3" /></x-form.field>
        <x-form.field for="new_name" :label="__('content.languages.native_name')"><x-form.input id="new_name" wire:model="new_name" required /></x-form.field>
        <x-button type="submit">{{ __('content.languages.add') }}</x-button>
    </form>
</div>
