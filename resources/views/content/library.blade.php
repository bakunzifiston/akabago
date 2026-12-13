<div>
    <x-flash />
    <h1 class="text-3xl">{{ __('content.library.title') }}</h1>
    <p class="mt-2 max-w-3xl text-ink-muted">{{ __('content.library.intro') }}</p>
    <div class="mt-4"><x-form.errors /></div>

    <div class="mt-6 flex flex-wrap items-end gap-3">
        <x-form.field for="filter_type" :label="__('content.library.type')">
            <x-form.select id="filter_type" wire:model.live="filter_type"><option value="">{{ __('content.library.all') }}</option>@foreach ($types as $t)<option value="{{ $t }}">{{ __('content.types.'.$t) }}</option>@endforeach</x-form.select>
        </x-form.field>
        <x-form.field for="filter_status" :label="__('content.library.status')">
            <x-form.select id="filter_status" wire:model.live="filter_status"><option value="">{{ __('content.library.all') }}</option>@foreach (['draft', 'in_review', 'approved', 'published', 'retired'] as $s)<option value="{{ $s }}">{{ __('content.status.'.$s) }}</option>@endforeach</x-form.select>
        </x-form.field>
    </div>

    @if ($canManage)
        <form wire:submit="create" class="mt-6 flex flex-wrap items-end gap-3 rounded-card bg-white p-4 shadow-soft ring-1 ring-ink/5">
            <x-form.field for="item_type" :label="__('content.library.new_item')">
                <x-form.select id="item_type" wire:model="item_type" required><option value="">{{ __('portal.select') }}</option>@foreach ($types as $t)<option value="{{ $t }}">{{ __('content.types.'.$t) }}</option>@endforeach</x-form.select>
            </x-form.field>
            <x-button type="submit">{{ __('content.library.create') }}</x-button>
        </form>
    @endif

    <ul class="mt-6 grid gap-3">
        @forelse ($items as $item)
            @php $latest = $item->versions->first(); $title = $latest?->translations->first()?->title; @endphp
            <li class="rounded-card bg-white p-4 shadow-soft ring-1 ring-ink/5" wire:key="item-{{ $item->public_id }}">
                <p class="flex flex-wrap items-center gap-2 font-extrabold">
                    <a href="{{ route('content.item', $item->public_id) }}" class="underline decoration-brand-500 decoration-2 underline-offset-4 hover:text-brand-800">{{ $title ?? $item->content_code }}</a>
                    <x-badge tone="learn">{{ __('content.types.'.$item->item_type) }}</x-badge>
                    <x-badge :tone="match ($latest?->status) { 'published' => 'brand', 'draft' => 'sun', 'retired' => 'coral', default => 'learn' }">{{ __('content.status.'.($latest?->status ?? 'draft')) }} · v{{ $latest?->version_no }}</x-badge>
                </p>
                <p class="text-sm text-ink-muted">{{ $item->content_code }}</p>
            </li>
        @empty
            <li class="rounded-card bg-white p-6 text-ink-muted ring-1 ring-ink/5">{{ __('content.library.none') }}</li>
        @endforelse
    </ul>
    <div class="mt-4">{{ $items->links() }}</div>
</div>
