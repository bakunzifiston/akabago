<div>
    <x-flash />
    <p><a href="{{ route('people.children') }}" class="font-bold text-brand-800 underline underline-offset-4">← {{ __('people.children.title') }}</a></p>
    <h1 class="mt-2 text-3xl">{{ $learner->display_name }}</h1>
    @if ($learner->status === 'archived')<p class="mt-2"><x-badge tone="coral">{{ __('people.status.archived') }}</x-badge> <span class="text-sm text-ink-muted">{{ __('people.child.archived_note') }}</span></p>@endif

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <section class="rounded-card bg-white p-6 shadow-soft ring-1 ring-ink/5" aria-labelledby="details-h">
            <h2 id="details-h" class="text-xl">{{ __('people.child.details') }}</h2>
            <dl class="mt-3 space-y-1">
                <div class="flex gap-2"><dt class="font-bold">{{ __('people.fields.display_name') }}:</dt><dd>{{ $learner->display_name }}</dd></div>
                @if ($learner->birth_year)<div class="flex gap-2"><dt class="font-bold">{{ __('people.fields.birth') }}:</dt><dd>{{ $learner->birth_year }}@if ($learner->birth_month)-{{ str_pad((string) $learner->birth_month, 2, '0', STR_PAD_LEFT) }}@endif</dd></div>@endif
            </dl>
            <h3 class="mt-5 text-lg">{{ __('people.child.school') }}</h3>
            <ul class="mt-2 space-y-1">
                @forelse ($enrollments as $e)<li>{{ $e->school_name }}: {{ $e->class_name }} <span class="text-sm text-ink-muted">({{ __('people.status.'.$e->status) }})</span></li>
                @empty<li class="text-ink-muted">{{ __('people.child.no_school') }}</li>@endforelse
            </ul>
        </section>

        <section class="rounded-card bg-white p-6 shadow-soft ring-1 ring-ink/5" aria-labelledby="consent-h">
            <h2 id="consent-h" class="text-xl">{{ __('people.child.consents') }}</h2>
            <ul class="mt-3 space-y-2">
                @foreach ($consents as $c)
                    <li>{{ __('people.consent.purposes.'.$c->purpose->code) }}: <strong>{{ __('people.status.'.$c->status) }}</strong>
                        <span class="block text-sm text-ink-muted">{{ $c->granted_at->format('Y-m-d') }} · {{ __('people.consent.version', ['version' => $c->policyDocument->version]) }}</span></li>
                @endforeach
            </ul>
        </section>
    </div>

    <div class="mt-6"><livewire:activities.child-practice :learner-id="$learner->public_id" /></div>

    @if ($canManage)
        <section class="mt-8 rounded-card bg-coral-50 p-6 ring-1 ring-coral-200" aria-labelledby="rights-h">
            <h2 id="rights-h" class="text-xl">{{ __('people.child.rights_title') }}</h2>

            @if ($learner->status === 'active')
                <p class="mt-2 max-w-2xl">{{ __('people.child.withdraw_text') }}</p>
                <x-button type="button" variant="secondary" class="mt-3" wire:click="withdraw" wire:confirm="{{ __('people.child.withdraw_confirm') }}">{{ __('people.child.withdraw_button') }}</x-button>
            @endif

            <h3 class="mt-6 text-lg">{{ __('people.child.delete_title') }}</h3>
            <p class="mt-1 max-w-2xl">{{ __('people.child.delete_text') }}</p>
            <form wire:submit="delete" class="mt-3 max-w-md space-y-3">
                <x-form.field for="confirm_delete" :label="__('people.child.delete_type', ['name' => $learner->display_name])"><x-form.input id="confirm_delete" wire:model="confirm_delete" autocomplete="off" /></x-form.field>
                <x-button type="submit" class="!bg-coral-700 hover:!bg-coral-700/90">{{ __('people.child.delete_button') }}</x-button>
            </form>
        </section>
    @endif
</div>
