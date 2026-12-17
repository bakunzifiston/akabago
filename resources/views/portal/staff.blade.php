<div>
    <x-flash />
    <h1 class="text-3xl">{{ __('portal.staff.title') }}</h1>
    <p class="mt-2 max-w-3xl text-ink-muted">{{ __('portal.staff.intro') }}</p>

    <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_24rem]">
        <section aria-labelledby="staff-h">
            <h2 id="staff-h" class="mb-3 text-xl">{{ __('portal.staff.list_title') }}</h2>
            @error('staff')<p role="alert" class="mb-3 rounded-card bg-coral-100 p-3 font-bold text-coral-700">{{ $message }}</p>@enderror
            <ul class="space-y-3">
                @foreach ($staff as $m)
                    <li class="flex flex-wrap items-center justify-between gap-3 rounded-card bg-white p-4 shadow-soft ring-1 ring-ink/5" wire:key="staff-{{ $m->id }}">
                        <div>
                            <p class="font-extrabold">{{ $m->user->name }} @if ($m->user_id === $selfId)<span class="text-sm font-bold text-ink-muted">({{ __('portal.staff.you') }})</span>@endif</p>
                            <p class="text-sm text-ink-muted">{{ $m->user->email }} · {{ __('portal.staff.types.'.$m->type->value) }}</p>
                        </div>
                        @if ($m->user_id !== $selfId && ($m->type->value !== 'school_admin' || $canCreateAdmins))
                            <x-button type="button" variant="ghost" wire:click="end({{ $m->id }})" wire:confirm="{{ __('portal.staff.end_confirm', ['name' => $m->user->name]) }}">{{ __('portal.staff.end') }}</x-button>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>

        <section aria-labelledby="invite-h" class="h-fit rounded-card bg-white p-6 shadow-soft ring-1 ring-ink/5">
            <h2 id="invite-h" class="text-xl">{{ __('portal.staff.invite_title') }}</h2>
            <p class="mt-2 text-sm text-ink-muted">{{ __('portal.staff.invite_hint') }}</p>
            <form wire:submit="invite" class="mt-4 space-y-4">
                <x-form.field for="name" :label="__('portal.staff.fields.name')"><x-form.input id="name" wire:model="name" required /></x-form.field>
                <x-form.field for="email" :label="__('portal.staff.fields.email')"><x-form.input id="email" type="email" wire:model="email" autocomplete="off" required /></x-form.field>
                @if ($canCreateAdmins)
                    <x-form.field for="type" :label="__('portal.staff.fields.type')">
                        <x-form.select id="type" wire:model="type">
                            <option value="teacher">{{ __('portal.staff.types.teacher') }}</option>
                            <option value="school_admin">{{ __('portal.staff.types.school_admin') }}</option>
                        </x-form.select>
                    </x-form.field>
                @endif
                <x-button type="submit" class="w-full">{{ __('portal.staff.invite_button') }}</x-button>
            </form>
        </section>
    </div>
</div>
