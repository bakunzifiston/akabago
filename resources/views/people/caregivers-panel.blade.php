<section class="rounded-card bg-white p-6 shadow-soft ring-1 ring-ink/5" aria-labelledby="cg-h">
    <h2 id="cg-h" class="text-xl">{{ __('people.caregivers.title') }}</h2>

    @if (session('caregiver_status'))<p role="status" class="mt-3 rounded-card bg-grow-100 p-3 font-bold text-grow-800">{{ session('caregiver_status') }}</p>@endif
    @error('invitation')<p role="alert" class="mt-3 font-bold text-coral-700">{{ $message }}</p>@enderror

    @if ($manage)
        <p class="mt-2 max-w-2xl text-sm text-ink-muted">{{ __('people.caregivers.intro') }}</p>

        <ul class="mt-4 space-y-2">
            @foreach ($adults as $g)
                <li class="flex flex-wrap items-center justify-between gap-3 rounded-card bg-brand-50 p-3" wire:key="adult-{{ $g->id }}">
                    <span><span class="font-extrabold">{{ $g->user->name }}</span> @if ($g->user_id === $selfId)<span class="text-sm text-ink-muted">({{ __('portal.staff.you') }})</span>@endif
                        <span class="block text-sm text-ink-muted">{{ __('people.relationships.'.$g->relationship->value) }} · {{ $g->is_primary ? __('people.caregivers.role_guardian') : __('people.caregivers.role_helper') }}</span></span>
                    @if (! $g->is_primary && $g->user_id !== $selfId)
                        <x-button type="button" variant="ghost" wire:click="remove({{ $g->id }})" wire:confirm="{{ __('people.caregivers.remove_confirm', ['name' => $g->user->name]) }}">{{ __('people.caregivers.remove') }}</x-button>
                    @endif
                </li>
            @endforeach
            @foreach ($invitations as $inv)
                <li class="flex flex-wrap items-center justify-between gap-3 rounded-card bg-sun-100 p-3" wire:key="inv-{{ $inv->public_id }}">
                    <span><span class="font-extrabold">{{ preg_replace('/^(.).*(@.*)$/u', '$1***$2', $inv->email) }}</span>
                        <span class="block text-sm">{{ __('people.caregivers.pending') }} · {{ __('people.relationships.'.$inv->relationship->value) }} · {{ __('people.caregivers.expires', ['date' => $inv->expires_at->format('Y-m-d')]) }}</span></span>
                    <x-button type="button" variant="ghost" wire:click="cancelInvitation('{{ $inv->public_id }}')">{{ __('people.caregivers.cancel') }}</x-button>
                </li>
            @endforeach
        </ul>

        @if ($adultCount + $invitations->count() < $max)
            <form wire:submit="invite" class="mt-5 grid max-w-2xl gap-3 sm:grid-cols-2">
                <x-form.field for="cg-email" :label="__('people.caregivers.email')"><x-form.input id="cg-email" type="email" wire:model="email" autocomplete="off" required /></x-form.field>
                <x-form.field for="cg-rel" :label="__('people.caregivers.relationship')">
                    <x-form.select id="cg-rel" wire:model="relationship">@foreach ($relationships as $r)<option value="{{ $r->value }}">{{ __('people.relationships.'.$r->value) }}</option>@endforeach</x-form.select>
                </x-form.field>
                <div class="sm:col-span-2"><x-button type="submit">{{ __('people.caregivers.invite') }}</x-button>
                    <p class="mt-2 text-sm text-ink-muted">{{ __('people.caregivers.limits_note', ['days' => \App\Modules\People\Models\CaregiverInvitation::VALID_DAYS]) }}</p></div>
            </form>
        @else
            <p class="mt-4 text-sm text-ink-muted">{{ __('people.caregivers.limit', ['count' => $max]) }}</p>
        @endif
    @else
        <p class="mt-2 max-w-2xl text-sm text-ink-muted">{{ trans_choice('people.caregivers.helper_view', $adultCount, ['count' => $adultCount]) }}</p>
        <p class="mt-3"><x-button type="button" variant="secondary" wire:click="leave" wire:confirm="{{ __('people.caregivers.leave_confirm') }}">{{ __('people.caregivers.leave') }}</x-button></p>
    @endif
</section>
