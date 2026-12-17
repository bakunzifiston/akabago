<div class="tone-coral">
    <x-flash />
    <x-ui.page-header icon="baby" tone="coral">{{ __('people.children.title') }}</x-ui.page-header>
    <p class="mt-2 max-w-2xl text-ink-muted">{{ __('people.children.intro') }}</p>

    @if (($pausedCount ?? 0) > 0)
        <p role="status" class="mt-6 max-w-2xl rounded-card bg-sun-100 p-4 font-bold">{{ trans_choice('people.caregivers.paused', $pausedCount, ['count' => $pausedCount]) }}</p>
    @endif

    <ul class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($children as $child)
            <li class="surface p-5">
                <p class="text-lg font-extrabold"><a href="{{ route('people.child', $child->public_id) }}" class="underline decoration-brand-500 decoration-2 underline-offset-4 hover:text-brand-800">{{ $child->display_name }}</a></p>
                @if ($child->status === 'archived')<x-badge tone="coral" class="mt-2">{{ __('people.status.archived') }}</x-badge>@endif
            </li>
        @empty
            <li class="rounded-card bg-white p-6 text-ink-muted ring-1 ring-ink/5 sm:col-span-2 lg:col-span-3">{{ __('people.children.empty') }}</li>
        @endforelse
    </ul>
</div>
