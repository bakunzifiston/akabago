<div>
    <x-flash />
    <h1 class="text-3xl">{{ __('activities.library.title') }}</h1>
    <p class="mt-2 max-w-3xl text-ink-muted">{{ __('activities.library.intro') }}</p>
    <div class="mt-4"><x-form.errors /></div>

    @if ($canManage)
        <form wire:submit="create" class="mt-6 flex flex-wrap items-end gap-3 rounded-card bg-white p-4 shadow-soft ring-1 ring-ink/5">
            <x-form.field for="activity_type" :label="__('activities.library.new')">
                <x-form.select id="activity_type" wire:model="activity_type" required><option value="">{{ __('portal.select') }}</option>@foreach ($types as $t)<option value="{{ $t->key() }}">{{ __($t->label()) }}</option>@endforeach</x-form.select>
            </x-form.field>
            <x-button type="submit">{{ __('activities.library.create') }}</x-button>
        </form>
    @endif

    <ul class="mt-6 grid gap-3">
        @forelse ($activities as $a)
            @php $latest = $a->versions->first(); $title = $latest?->translations->first()?->title; @endphp
            <li class="rounded-card bg-white p-4 shadow-soft ring-1 ring-ink/5" wire:key="act-{{ $a->public_id }}">
                <p class="flex flex-wrap items-center gap-2 font-extrabold">
                    <a href="{{ route('activities.editor', $a->public_id) }}" class="underline decoration-brand-500 decoration-2 underline-offset-4 hover:text-brand-800">{{ $title ?? $a->activity_code }}</a>
                    <x-badge tone="learn">{{ __('activities.types.'.$a->activity_type) }}</x-badge>
                    <x-badge :tone="match ($latest?->status) { 'published' => 'brand', 'draft' => 'sun', default => 'coral' }">{{ __('activities.status.'.($latest?->status ?? 'draft')) }} · v{{ $latest?->version_no }}</x-badge>
                </p>
                <p class="text-sm text-ink-muted">{{ $a->activity_code }}</p>
            </li>
        @empty
            <li class="rounded-card bg-white p-6 text-ink-muted ring-1 ring-ink/5">{{ __('activities.library.none') }}</li>
        @endforelse
    </ul>
</div>
