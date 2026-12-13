<div>
    <x-flash />
    @include('curriculum.partials.tabs', ['active' => 'wording'])
    <h1 class="mt-4 text-3xl">{{ __('curriculum.wording.title') }}</h1>
    <p class="mt-2 max-w-3xl text-ink-muted">{{ __('curriculum.wording.intro') }}</p>
    <div class="mt-4"><x-form.errors /></div>

    <div class="mt-6 grid gap-4 sm:grid-cols-3">
        <x-form.field for="framework" :label="__('curriculum.wording.framework')">
            <x-form.select id="framework" wire:model.live="framework"><option value="">{{ __('curriculum.wording.choose') }}</option>@foreach ($frameworks as $f)<option value="{{ $f->public_id }}">{{ $f->name }} · {{ $f->version }}</option>@endforeach</x-form.select>
        </x-form.field>
        <x-form.field for="locale" :label="__('curriculum.wording.language')">
            <x-form.select id="locale" wire:model.live="locale">@foreach ($languages as $l)<option value="{{ $l->code }}">{{ $l->name_native }}</option>@endforeach</x-form.select>
        </x-form.field>
        <x-form.field for="mode" :label="__('curriculum.wording.show')">
            <x-form.select id="mode" wire:model.live="mode"><option value="unreviewed">{{ __('curriculum.wording.mode_unreviewed') }}</option><option value="missing">{{ __('curriculum.wording.mode_missing') }}</option></x-form.select>
        </x-form.field>
    </div>

    @if ($selected && $mode === 'unreviewed')
        @if ($rows && $rows->count())
            <div class="mt-6"><x-button type="button" variant="secondary" wire:click="approveAllShown" wire:confirm="{{ __('curriculum.wording.approve_all') }}?">{{ __('curriculum.wording.approve_all') }}</x-button></div>
            <ul class="mt-4 space-y-3">
                @foreach ($rows as $label)
                    <li class="rounded-card bg-white p-4 shadow-soft ring-1 ring-ink/5" wire:key="label-{{ $label->id }}">
                        <p class="text-sm"><x-badge tone="learn">{{ __('curriculum.wording.types.'.$label->translatable_type) }}</x-badge> <strong>{{ $codes[$label->id] }}</strong></p>
                        @if ($english[$label->id] ?? null)<p class="mt-1 text-sm text-ink-muted">{{ __('curriculum.wording.english') }}: {{ $english[$label->id] }}</p>@endif
                        <label for="t-{{ $label->id }}" class="sr-only">{{ __('curriculum.wording.wording') }}</label>
                        <x-form.input id="t-{{ $label->id }}" class="mt-2" wire:model="text.{{ $label->id }}" value="{{ $label->value }}" />
                        <div class="mt-2 flex flex-wrap items-center gap-3">
                            <x-button type="button" variant="ghost" wire:click="save({{ $label->id }})">{{ __('curriculum.wording.save') }}</x-button>
                            @if ($label->last_edited_by_user_id === $userId)
                                <span class="text-xs text-ink-muted">{{ __('curriculum.wording.own_edit') }}</span>
                            @else
                                <x-button type="button" wire:click="approve({{ $label->id }})">{{ __('curriculum.wording.approve') }}</x-button>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $rows->links() }}</div>
        @else
            <p class="mt-6 rounded-card bg-white p-6 text-ink-muted ring-1 ring-ink/5">{{ __('curriculum.wording.nothing') }}</p>
        @endif
    @elseif ($selected && $mode === 'missing')
        @forelse ($missing as $record)
            @php $key = $record['type'].':'.$record['id']; @endphp
            <div class="mt-3 rounded-card bg-white p-4 shadow-soft ring-1 ring-ink/5" wire:key="missing-{{ $key }}">
                <p class="text-sm"><x-badge tone="learn">{{ __('curriculum.wording.types.'.$record['type']) }}</x-badge> <strong>{{ $record['code'] }}</strong></p>
                @if ($record['english'])<p class="mt-1 text-sm text-ink-muted">{{ __('curriculum.wording.english') }}: {{ $record['english'] }}</p>@endif
                <label for="m-{{ $record['type'] }}-{{ $record['id'] }}" class="sr-only">{{ __('curriculum.wording.wording') }}</label>
                <x-form.input id="m-{{ $record['type'] }}-{{ $record['id'] }}" class="mt-2" wire:model="text.{{ $key }}" />
                <x-button type="button" class="mt-2" wire:click="add('{{ $record['type'] }}', {{ $record['id'] }})">{{ __('curriculum.wording.add') }}</x-button>
            </div>
        @empty
            <p class="mt-6 rounded-card bg-white p-6 text-ink-muted ring-1 ring-ink/5">{{ __('curriculum.wording.nothing') }}</p>
        @endforelse
    @endif
</div>
