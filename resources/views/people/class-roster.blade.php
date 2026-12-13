<div>
    <x-flash />

    <p><a href="{{ route('schools.classes') }}" class="font-bold text-brand-800 underline underline-offset-4">← {{ __('portal.nav.classes') }}</a></p>
    <h1 class="mt-2 text-3xl">{{ $class->name }}@if ($class->stream) · {{ $class->stream }}@endif</h1>
    <p class="text-ink-muted">{{ $class->gradeLevel->name }} · {{ $class->academicYear->name }}</p>

    <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_26rem]">
        <section aria-labelledby="learners-h">
            <h2 id="learners-h" class="mb-3 text-xl">{{ __('people.class.learners') }}</h2>
            <p class="mb-3 text-sm text-ink-muted">{{ __('people.class.learners_note') }}</p>
            @forelse ($learners as $learner)
                <div class="mb-2 rounded-card bg-white p-4 shadow-soft ring-1 ring-ink/5">{{ $learner->display_name }}</div>
            @empty
                <p class="rounded-card bg-white p-6 text-ink-muted ring-1 ring-ink/5">{{ __('people.class.no_learners') }}</p>
            @endforelse
        </section>

        <section aria-labelledby="invite-h" class="h-fit space-y-6">
            <div class="rounded-card bg-white p-6 shadow-soft ring-1 ring-ink/5">
                <h2 id="invite-h" class="text-xl">{{ __('people.class.invite_title') }}</h2>
                <p class="mt-2 text-sm text-ink-muted">{{ __('people.class.invite_note') }}</p>
                <form wire:submit="invite" class="mt-4 space-y-4">
                    <x-form.field for="guardian_email" :label="__('people.class.guardian_email')"><x-form.input id="guardian_email" type="email" wire:model="guardian_email" required /></x-form.field>
                    <x-button type="submit" class="w-full">{{ __('people.class.send_invitation') }}</x-button>
                </form>
            </div>

            <div>
                <h3 class="mb-2 text-lg">{{ __('people.class.invitations') }}</h3>
                @forelse ($invitations as $invitation)
                    <div class="mb-2 rounded-card bg-white p-4 text-sm shadow-soft ring-1 ring-ink/5" wire:key="inv-{{ $invitation->public_id }}">
                        <p class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-extrabold">{{ $invitation->reference_code }}</span>
                            <x-badge :tone="match ($invitation->status) { 'invited' => 'sun', 'activated' => 'brand', default => 'coral' }">{{ __('people.status.'.$invitation->status) }}</x-badge>
                        </p>
                        @if ($invitation->status === 'invited')
                            <p class="text-ink-muted">{{ $invitation->maskedEmail() }} · {{ __('people.class.expires', ['date' => $invitation->expires_at->format('Y-m-d')]) }}</p>
                            <button type="button" wire:click="cancel('{{ $invitation->public_id }}')" class="mt-1 font-bold text-coral-700 underline underline-offset-4">{{ __('people.class.cancel') }}</button>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-ink-muted">{{ __('people.class.no_invitations') }}</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
