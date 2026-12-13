<div>
    <x-flash />
    <p><a href="{{ route('activities.library') }}" class="font-bold text-brand-800 underline underline-offset-4">← {{ __('activities.library.title') }}</a></p>
    <h1 class="mt-2 text-3xl">{{ $activity->activity_code }} <x-badge tone="learn" class="align-middle">{{ __('activities.types.'.$activity->activity_type) }}</x-badge></h1>
    <div class="mt-4"><x-form.errors /></div>

    <nav aria-label="{{ __('content.item.versions') }}" class="mt-4 flex flex-wrap gap-2">
        @foreach ($activity->versions as $v)
            <a href="{{ route('activities.editor', ['activityId' => $activity->public_id, 'v' => $v->version_no]) }}" @if ($v->id === $version->id) aria-current="page" @endif
               @class(['inline-flex min-h-10 items-center rounded-full px-4 text-sm font-extrabold', 'bg-brand-700 text-white' => $v->id === $version->id, 'bg-white ring-1 ring-ink/15 hover:bg-brand-50' => $v->id !== $version->id])>v{{ $v->version_no }} · {{ __('activities.status.'.$v->status) }}</a>
        @endforeach
    </nav>

    @php $editable = $canManage && $version->status === 'draft'; @endphp

    @if ($canManage)
        <section class="mt-6 flex flex-wrap items-center gap-3 rounded-card bg-brand-50 p-4">
            <p class="font-bold">{{ __('activities.status.'.$version->status) }}</p>
            @if ($version->status === 'draft')<x-button type="button" wire:click="publish" wire:confirm="{{ __('activities.editor.publish_confirm') }}">{{ __('activities.editor.publish') }}</x-button>@endif
            @if ($version->status === 'published')<x-button type="button" variant="secondary" wire:click="retire" wire:confirm="{{ __('activities.editor.retire_confirm') }}">{{ __('activities.editor.retire') }}</x-button>@endif
            @if (in_array($version->status, ['published', 'retired'], true))<x-button type="button" variant="secondary" wire:click="newVersion">{{ __('activities.editor.new_version') }}</x-button>@endif
        </section>
        <p class="mt-2 text-sm text-ink-muted">{{ __('activities.editor.rules') }}</p>
        @if ($version->status === 'draft')
            <p class="mt-1 text-sm">{{ $playableIn === [] ? __('activities.editor.playable_none') : __('activities.editor.playable_in', ['languages' => implode(', ', $playableIn)]) }}</p>
        @endif
    @endif

    <div class="mt-8 grid gap-8 lg:grid-cols-2">
        <section class="space-y-4">
            <h2 class="text-xl">{{ __('activities.editor.items') }}</h2>
            @if ($editable)
                <form wire:submit="saveStructure" class="space-y-3 rounded-card bg-white p-5 shadow-soft ring-1 ring-ink/5">
                    <x-form.field for="options" :label="__('activities.editor.options')" :hint="__('activities.editor.options_hint')">
                        <x-form.select id="options" wire:model="options">@foreach ([2, 3, 4] as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach</x-form.select>
                    </x-form.field>
                    <fieldset class="space-y-1"><legend class="font-bold">{{ __('activities.editor.choose_items') }}</legend>
                        @forelse ($items as $i)
                            <label class="flex min-h-9 items-center gap-3"><input type="checkbox" wire:model="item_ids" value="{{ $i['id'] }}" class="size-5 rounded border-ink/40 text-brand-700"> <span>{{ $i['title'] }} <span class="text-sm text-ink-muted">({{ __('content.types.'.$i['type']) }}, {{ $i['code'] }})</span></span></label>
                        @empty
                            <p class="text-ink-muted">{{ __('activities.editor.no_items') }}</p>
                        @endforelse
                    </fieldset>
                    <x-button type="submit">{{ __('activities.editor.save') }}</x-button>
                </form>
            @else
                <p class="rounded-card bg-white p-4 ring-1 ring-ink/5">{{ __('activities.editor.items_count', ['count' => $version->items->count(), 'options' => $version->config['options'] ?? '?']) }}</p>
            @endif
        </section>

        <section class="space-y-4">
            <h2 class="text-xl">{{ __('activities.editor.titles') }}</h2>
            @foreach ($version->translations as $t)
                <div class="rounded-card bg-white p-4 shadow-soft ring-1 ring-ink/5" wire:key="avt-{{ $t->id }}"><p class="font-extrabold">{{ $t->title }} <x-badge tone="learn">{{ $t->locale }}</x-badge></p>@if ($t->instructions)<p class="text-sm text-ink-muted">{{ $t->instructions }}</p>@endif</div>
            @endforeach
            @if ($editable)
                <form wire:submit="saveTranslation" class="space-y-3 rounded-card bg-white p-5 shadow-soft ring-1 ring-ink/5">
                    <x-form.field for="tr_locale" :label="__('content.item.language')"><x-form.select id="tr_locale" wire:model="tr_locale" required><option value="">{{ __('portal.select') }}</option>@foreach ($languages as $l)<option value="{{ $l->code }}">{{ $l->name_native }}</option>@endforeach</x-form.select></x-form.field>
                    <x-form.field for="tr_title" :label="__('content.item.title')"><x-form.input id="tr_title" wire:model="tr_title" required maxlength="150" /></x-form.field>
                    <x-form.field for="tr_instructions" :label="__('activities.editor.instructions')"><x-form.input id="tr_instructions" wire:model="tr_instructions" maxlength="500" /></x-form.field>
                    <x-button type="submit">{{ __('activities.editor.save_title') }}</x-button>
                </form>
            @endif
        </section>
    </div>
</div>
