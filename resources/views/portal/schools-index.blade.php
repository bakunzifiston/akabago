<div>
    <x-flash />

    <h1 class="text-3xl">{{ __('portal.schools.title') }}</h1>
    <p class="mt-2 max-w-2xl text-ink-muted">{{ __('portal.schools.intro') }}</p>

    <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_24rem]">
        <section aria-labelledby="list-h">
            <h2 id="list-h" class="mb-3 text-xl">{{ __('portal.schools.list_title') }}</h2>
            @forelse ($schools as $school)
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2 rounded-card bg-white p-4 shadow-soft ring-1 ring-ink/5">
                    <div>
                        <p class="font-extrabold">{{ $school->name }}</p>
                        <p class="text-sm text-ink-muted">{{ __('portal.schools.types.'.$school->type) }}@if ($school->school_code) · {{ $school->school_code }}@endif</p>
                    </div>
                    <x-badge :tone="$school->isActive() ? 'brand' : 'coral'">{{ __('portal.status.'.$school->status) }}</x-badge>
                </div>
            @empty
                <p class="rounded-card bg-white p-6 text-ink-muted ring-1 ring-ink/5">{{ __('portal.schools.empty') }}</p>
            @endforelse
        </section>

        <section aria-labelledby="create-h" class="h-fit rounded-card bg-white p-6 shadow-soft ring-1 ring-ink/5">
            <h2 id="create-h" class="text-xl">{{ __('portal.schools.create_title') }}</h2>
            <form wire:submit="create" class="mt-4 space-y-4">
                <x-form.field for="name" :label="__('portal.schools.fields.name')"><x-form.input id="name" wire:model="name" required /></x-form.field>
                <x-form.field for="type" :label="__('portal.schools.fields.type')">
                    <x-form.select id="type" wire:model="type">
                        @foreach ($types as $type)<option value="{{ $type }}">{{ __('portal.schools.types.'.$type) }}</option>@endforeach
                    </x-form.select>
                </x-form.field>
                <x-form.field for="school_code" :label="__('portal.schools.fields.code')" :hint="__('portal.schools.code_hint')"><x-form.input id="school_code" wire:model="school_code" /></x-form.field>
                <x-form.field for="contact_email" :label="__('portal.schools.fields.email')"><x-form.input id="contact_email" type="email" wire:model="contact_email" /></x-form.field>
                <x-form.field for="contact_phone" :label="__('portal.schools.fields.phone')"><x-form.input id="contact_phone" wire:model="contact_phone" /></x-form.field>
                <x-button type="submit" class="w-full">{{ __('portal.schools.create_button') }}</x-button>
            </form>
        </section>
    </div>
</div>
