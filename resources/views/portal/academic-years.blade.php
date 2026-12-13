<div>
    <x-flash />

    <h1 class="text-3xl">{{ __('portal.years.title') }}</h1>
    <p class="mt-2 max-w-2xl text-ink-muted">{{ __('portal.years.intro') }}</p>

    <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_28rem]">
        <section aria-labelledby="list-h">
            <h2 id="list-h" class="mb-3 text-xl">{{ __('portal.years.list_title') }}</h2>
            @forelse ($years as $year)
                <div class="mb-3 rounded-card bg-white p-4 shadow-soft ring-1 ring-ink/5">
                    <p class="flex flex-wrap items-center gap-2 font-extrabold">{{ $year->name }}
                        @if ($year->is_current)<x-badge tone="brand">{{ __('portal.years.current') }}</x-badge>@endif</p>
                    <p class="text-sm text-ink-muted">{{ $year->starts_on->format('Y-m-d') }} – {{ $year->ends_on->format('Y-m-d') }}</p>
                    @if ($year->terms->isNotEmpty())
                        <ul class="mt-2 space-y-1 text-sm">
                            @foreach ($year->terms as $term)
                                <li>{{ $term->name }}: {{ $term->starts_on->format('Y-m-d') }} – {{ $term->ends_on->format('Y-m-d') }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @empty
                <p class="rounded-card bg-white p-6 text-ink-muted ring-1 ring-ink/5">{{ __('portal.years.empty') }}</p>
            @endforelse
        </section>

        @if ($canManage)
            <section aria-labelledby="create-h" class="h-fit rounded-card bg-white p-6 shadow-soft ring-1 ring-ink/5">
                <h2 id="create-h" class="text-xl">{{ __('portal.years.create_title') }}</h2>
                <form wire:submit="create" class="mt-4 space-y-4">
                    <x-form.field for="name" :label="__('portal.years.fields.name')"><x-form.input id="name" wire:model="name" required /></x-form.field>
                    <x-form.field for="starts_on" :label="__('portal.years.fields.starts')"><x-form.input id="starts_on" type="date" wire:model="starts_on" required /></x-form.field>
                    <x-form.field for="ends_on" :label="__('portal.years.fields.ends')"><x-form.input id="ends_on" type="date" wire:model="ends_on" required /></x-form.field>
                    <label class="flex min-h-11 items-center gap-3 font-bold"><input type="checkbox" wire:model="is_current" class="size-5 rounded border-ink/40 text-brand-700"> {{ __('portal.years.fields.current') }}</label>

                    <fieldset class="space-y-3 rounded-control bg-brand-50 p-4">
                        <legend class="px-1 font-extrabold">{{ __('portal.years.terms_title') }}</legend>
                        @foreach ($terms as $i => $term)
                            <div class="space-y-2 rounded-control bg-white p-3" wire:key="term-{{ $i }}">
                                <x-form.field :for="'terms.'.$i.'.name'" :label="__('portal.years.fields.term_name')"><x-form.input :id="'terms.'.$i.'.name'" wire:model="terms.{{ $i }}.name" /></x-form.field>
                                <div class="grid grid-cols-2 gap-2">
                                    <x-form.field :for="'terms.'.$i.'.starts_on'" :label="__('portal.years.fields.starts')"><x-form.input :id="'terms.'.$i.'.starts_on'" type="date" wire:model="terms.{{ $i }}.starts_on" /></x-form.field>
                                    <x-form.field :for="'terms.'.$i.'.ends_on'" :label="__('portal.years.fields.ends')"><x-form.input :id="'terms.'.$i.'.ends_on'" type="date" wire:model="terms.{{ $i }}.ends_on" /></x-form.field>
                                </div>
                                @if (count($terms) > 1)
                                    <button type="button" wire:click="removeTerm({{ $i }})" class="text-sm font-bold text-coral-700 underline">{{ __('portal.years.remove_term') }}</button>
                                @endif
                            </div>
                        @endforeach
                        @error('terms')<p class="text-sm font-bold text-coral-700" role="alert">{{ $message }}</p>@enderror
                        <x-button type="button" variant="secondary" wire:click="addTerm">{{ __('portal.years.add_term') }}</x-button>
                    </fieldset>

                    <x-button type="submit" class="w-full">{{ __('portal.years.create_button') }}</x-button>
                </form>
            </section>
        @endif
    </div>
</div>
