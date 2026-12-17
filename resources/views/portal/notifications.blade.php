<div class="tone-coral">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-ui.page-header icon="bell" tone="coral">{{ __('portal.notifications.title') }}</x-ui.page-header>
        @if ($unread > 0)
            <x-button type="button" variant="secondary" wire:click="markAllRead">{{ __('portal.notifications.mark_all') }}</x-button>
        @endif
    </div>
    <p class="mt-2 max-w-3xl text-ink-muted">{{ __('portal.notifications.intro') }}</p>

    <ul class="mt-6 space-y-2">
        @forelse ($notifications as $n)
            <li wire:key="n-{{ $n->id }}">
                <button type="button" wire:click="open('{{ $n->id }}')" @class([
                    'flex w-full min-h-14 items-center gap-3 rounded-card p-4 text-left shadow-soft ring-1 ring-ink/5 hover:bg-brand-50',
                    'bg-white' => $n->read_at !== null,
                    'bg-brand-100 font-extrabold' => $n->read_at === null,
                ])>
                    <span aria-hidden="true" @class(['size-3 shrink-0 rounded-full', 'bg-brand-600' => $n->read_at === null, 'bg-transparent' => $n->read_at !== null])></span>
                    <span class="flex-1">{{ $lines[$n->id] }}
                        <span class="block text-xs font-bold text-ink-muted"><time datetime="{{ $n->created_at->utc()->toIso8601String() }}">{{ $n->created_at->setTimezone(config('akabago.display_timezone'))->format('Y-m-d H:i') }}</time>@if ($n->read_at === null) · {{ __('portal.notifications.new') }}@endif</span></span>
                </button>
            </li>
        @empty
            <li class="rounded-card bg-white p-6 text-ink-muted ring-1 ring-ink/5">{{ __('portal.notifications.empty') }}</li>
        @endforelse
    </ul>

    <div class="mt-6">{{ $notifications->links() }}</div>
</div>
