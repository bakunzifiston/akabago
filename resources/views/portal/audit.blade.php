<div class="tone-sun">
    <x-ui.page-header icon="scroll-text" tone="sun">{{ __('portal.audit.title') }}</x-ui.page-header>
    <p class="mt-2 max-w-3xl text-ink-muted">{{ __('portal.audit.intro') }}</p>

    <form class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3" wire:submit.prevent>
        <x-form.field for="f-action" :label="__('portal.audit.filters.action')">
            <x-form.select id="f-action" wire:model.live="action">
                <option value="">{{ __('portal.users.all') }}</option>
                @foreach ($actions as $a)<option value="{{ $a }}">{{ $a }}</option>@endforeach
            </x-form.select>
        </x-form.field>
        <x-form.field for="f-school" :label="__('portal.audit.filters.school')">
            <x-form.select id="f-school" wire:model.live="school">
                <option value="">{{ __('portal.users.all') }}</option>
                @foreach ($schools as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
            </x-form.select>
        </x-form.field>
        <x-form.field for="f-actor" :label="__('portal.audit.filters.actor')"><x-form.input id="f-actor" wire:model.live.debounce.500ms="actor" autocomplete="off" /></x-form.field>
        <x-form.field for="f-learner" :label="__('portal.audit.filters.learner')"><x-form.input id="f-learner" inputmode="numeric" wire:model.live.debounce.500ms="learner" autocomplete="off" /></x-form.field>
        <x-form.field for="f-from" :label="__('portal.audit.filters.from')"><x-form.input id="f-from" type="date" wire:model.live="from" /></x-form.field>
        <x-form.field for="f-to" :label="__('portal.audit.filters.to')"><x-form.input id="f-to" type="date" wire:model.live="to" /></x-form.field>
        <div class="sm:col-span-2 lg:col-span-3"><x-button type="button" variant="ghost" wire:click="clear">{{ __('portal.audit.clear') }}</x-button></div>
    </form>

    <p class="mt-4 text-sm text-ink-muted">{{ __('portal.audit.timezone', ['zone' => $timezone]) }} · {{ trans_choice('portal.audit.count', $rows->total(), ['count' => $rows->total()]) }}</p>

    <ul class="mt-3 space-y-2">
        @forelse ($rows as $row)
            <li class="surface-row p-4" wire:key="audit-{{ $row->id }}">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <p class="font-extrabold">{{ $row->action }}</p>
                    <p class="text-sm text-ink-muted"><time datetime="{{ $row->occurred_at->utc()->toIso8601String() }}">{{ $row->occurred_at->setTimezone($timezone)->format('Y-m-d H:i:s') }}</time></p>
                </div>
                <p class="mt-1 text-sm">
                    <span class="font-bold">{{ __('portal.audit.by') }}:</span>
                    @if ($row->actor_user_id) {{ $actors[$row->actor_user_id] ?? __('portal.audit.unknown_user') }} (#{{ $row->actor_user_id }})@else {{ __('portal.audit.system') }}@endif
                    @if ($row->actor_role)· {{ $row->actor_role }}@endif
                    @if ($row->school_id)· <span class="font-bold">{{ __('portal.audit.school') }}:</span> {{ $schools[$row->school_id] ?? '#'.$row->school_id }}@endif
                    @if ($row->subject_type)· {{ class_basename($row->subject_type) }} #{{ $row->subject_id }}@endif
                    @if ($row->learner_id)· <span class="font-bold">{{ __('portal.audit.learner') }}:</span> #{{ $row->learner_id }}@endif
                </p>
                @if ($row->changes)
                    <p class="mt-1 break-words rounded bg-surface px-2 py-1 font-mono text-xs text-ink-muted">{{ json_encode($row->changes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</p>
                @endif
            </li>
        @empty
            <li class="rounded-card bg-white p-6 text-ink-muted ring-1 ring-ink/5">{{ __('portal.audit.empty') }}</li>
        @endforelse
    </ul>

    <div class="mt-6">{{ $rows->links() }}</div>
</div>
