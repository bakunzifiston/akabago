<div class="tone-magic">
    <x-flash />
    <x-ui.page-header icon="user-cog" tone="magic">{{ __('portal.users.title') }}</x-ui.page-header>
    <p class="mt-2 max-w-3xl text-ink-muted">{{ __('portal.users.intro') }}</p>

    <div class="mt-6 flex flex-wrap items-end gap-3">
        <div class="min-w-64 flex-1">
            <label for="search" class="mb-1 block text-sm font-bold">{{ __('portal.users.search') }}</label>
            <x-form.input id="search" type="search" wire:model.live.debounce.400ms="search" autocomplete="off" />
        </div>
        <div>
            <label for="status" class="mb-1 block text-sm font-bold">{{ __('portal.users.status') }}</label>
            <x-form.select id="status" wire:model.live="status">
                <option value="">{{ __('portal.users.all') }}</option>
                <option value="active">{{ __('portal.users.states.active') }}</option>
                <option value="suspended">{{ __('portal.users.states.suspended') }}</option>
            </x-form.select>
        </div>
    </div>

    @if ($pending !== '' && $target)
        <section role="dialog" aria-labelledby="confirm-h" class="mt-6 rounded-card bg-coral-50 p-6 ring-2 ring-coral-200">
            <h2 id="confirm-h" class="text-xl">{{ __('portal.users.confirm_title.'.$pending, ['name' => $target->name]) }}</h2>
            <p class="mt-1 max-w-2xl text-sm">{{ __('portal.users.confirm_hint.'.$pending) }}</p>
            <form wire:submit="confirm" class="mt-4 grid max-w-2xl gap-4 sm:grid-cols-2">
                <x-form.field for="reason" :label="__('portal.users.reason')">
                    <x-form.select id="reason" wire:model="reason" required>
                        <option value="">{{ __('portal.select') }}</option>
                        @foreach ($reasons as $code)<option value="{{ $code }}">{{ __('portal.users.reasons.'.$code) }}</option>@endforeach
                    </x-form.select>
                </x-form.field>
                <x-form.field for="confirm_password" :label="__('portal.users.your_password')">
                    <x-form.input id="confirm_password" type="password" wire:model="confirm_password" autocomplete="current-password" required />
                </x-form.field>
                <div class="flex flex-wrap gap-3 sm:col-span-2">
                    <x-button type="submit">{{ __('portal.users.confirm') }}</x-button>
                    <x-button type="button" variant="ghost" wire:click="cancel">{{ __('portal.users.cancel') }}</x-button>
                </div>
            </form>
            @error('user')<p role="alert" class="mt-3 font-bold text-coral-700">{{ $message }}</p>@enderror
        </section>
    @endif

    <ul class="mt-6 space-y-3">
        @forelse ($users as $u)
            @php
                $roles = $u->platformRoleAssignments->map(fn ($a) => __('portal.users.platform_roles.'.$a->role->value))->all();
                $school = ($staffRoles[$u->id] ?? collect())->map(fn ($m) => $m->school->name.' ('.__('portal.staff.types.'.$m->type->value).')')->all();
                $isPlatform = $u->platformRoleAssignments->contains(fn ($a) => in_array($a->role->value, ['super_admin', 'platform_admin'], true));
            @endphp
            <li class="surface-row p-4" wire:key="user-{{ $u->public_id }}">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-extrabold">{{ $u->name }}
                            @if ($u->id === $actorId)<span class="text-sm font-bold text-ink-muted">({{ __('portal.staff.you') }})</span>@endif
                            <x-badge :tone="$u->isActive() ? 'brand' : 'coral'">{{ __('portal.users.states.'.$u->status) }}</x-badge></p>
                        <p class="break-all text-sm text-ink-muted">{{ $u->email }}</p>
                        <p class="mt-1 text-sm">
                            @if ($roles || $school){{ implode(' · ', array_merge($roles, $school)) }}@else<span class="text-ink-muted">{{ __('portal.users.no_staff_role') }}</span>@endif
                            · {{ $u->two_factor_confirmed_at ? __('portal.users.mfa_on') : __('portal.users.mfa_off') }}
                        </p>
                    </div>
                    @if ($u->id !== $actorId)
                        <div class="flex flex-wrap gap-2">
                            @if ($u->isActive())
                                <x-button type="button" variant="ghost" wire:click="begin('{{ $u->public_id }}', 'suspend')">{{ __('portal.users.suspend') }}</x-button>
                            @else
                                <x-button type="button" variant="ghost" wire:click="begin('{{ $u->public_id }}', 'reactivate')">{{ __('portal.users.reactivate') }}</x-button>
                            @endif
                            @if ($u->two_factor_confirmed_at)
                                <x-button type="button" variant="ghost" wire:click="begin('{{ $u->public_id }}', 'two_factor')">{{ __('portal.users.clear_2fa') }}</x-button>
                            @endif
                        </div>
                    @endif
                </div>
            </li>
        @empty
            <li class="rounded-card bg-white p-6 text-ink-muted ring-1 ring-ink/5">{{ __('portal.users.empty') }}</li>
        @endforelse
    </ul>

    <div class="mt-6">{{ $users->links() }}</div>
</div>
