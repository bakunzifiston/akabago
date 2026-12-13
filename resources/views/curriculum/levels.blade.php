<div>
    <x-flash />
    @include('curriculum.partials.tabs', ['active' => 'levels'])
    <h1 class="mt-4 text-3xl">{{ __('curriculum.levels.title') }}</h1>
    <p class="mt-2 max-w-3xl text-ink-muted">{{ __('curriculum.levels.intro') }}</p>
    <div class="mt-4"><x-form.errors /></div>

    <div class="mt-8 grid gap-8 lg:grid-cols-2">
        <section aria-labelledby="lv-h" class="space-y-4">
            <h2 id="lv-h" class="text-xl">{{ __('curriculum.levels.education_levels') }}</h2>
            @forelse ($levels as $level)
                <div class="rounded-card bg-white p-4 shadow-soft ring-1 ring-ink/5" wire:key="lvl-{{ $level->id }}">
                    <p class="font-extrabold">{{ $level->code }} <span class="text-sm font-bold text-ink-muted">#{{ $level->sequence }}</span>
                        @if ($level->is_placeholder)<x-badge tone="sun" class="ml-2">placeholder</x-badge>@endif</p>
                    <ul class="mt-2 space-y-1 text-sm">
                        @foreach ($level->gradeLevels->sortBy('sequence') as $grade)
                            <li>{{ $grade->name }} <span class="text-ink-muted">({{ $grade->code }})</span>@if ($grade->typical_age_min_months !== null) <span class="text-ink-muted">· {{ $grade->typical_age_min_months }}–{{ $grade->typical_age_max_months ?? '?' }}</span>@endif</li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <p class="rounded-card bg-white p-6 text-ink-muted ring-1 ring-ink/5">{{ __('curriculum.levels.none') }}</p>
            @endforelse
        </section>

        <section class="space-y-6">
            <form wire:submit="createLevel" class="space-y-3 rounded-card bg-white p-5 shadow-soft ring-1 ring-ink/5">
                <h2 class="text-lg">{{ __('curriculum.levels.add_level') }}</h2>
                <p class="text-xs text-ink-muted">{{ __('curriculum.levels.source_hint') }}</p>
                <x-form.field for="level_code" :label="__('curriculum.levels.code')"><x-form.input id="level_code" wire:model="level_code" required /></x-form.field>
                <x-form.field for="level_sequence" :label="__('curriculum.levels.sequence')"><x-form.input id="level_sequence" type="number" wire:model="level_sequence" required /></x-form.field>
                <x-button type="submit">{{ __('curriculum.levels.add_level') }}</x-button>
            </form>

            <form wire:submit="createGrade" class="space-y-3 rounded-card bg-white p-5 shadow-soft ring-1 ring-ink/5">
                <h2 class="text-lg">{{ __('curriculum.levels.add_grade') }}</h2>
                @if ($levels->isEmpty())
                    <p class="text-ink-muted">{{ __('curriculum.levels.no_levels_for_grades') }}</p>
                @else
                    <x-form.field for="grade_level" :label="__('curriculum.levels.level')">
                        <x-form.select id="grade_level" wire:model="grade_level" required><option value="">{{ __('curriculum.manage.choose') }}</option>@foreach ($levels as $l)<option value="{{ $l->id }}">{{ $l->code }}</option>@endforeach</x-form.select>
                    </x-form.field>
                    <x-form.field for="grade_code" :label="__('curriculum.levels.code')"><x-form.input id="grade_code" wire:model="grade_code" required /></x-form.field>
                    <x-form.field for="grade_name" :label="__('curriculum.levels.name')"><x-form.input id="grade_name" wire:model="grade_name" required /></x-form.field>
                    <x-form.field for="grade_sequence" :label="__('curriculum.levels.sequence')"><x-form.input id="grade_sequence" type="number" wire:model="grade_sequence" required /></x-form.field>
                    <div class="grid grid-cols-2 gap-3">
                        <x-form.field for="age_min" :label="__('curriculum.levels.age_min')"><x-form.input id="age_min" type="number" wire:model="age_min" /></x-form.field>
                        <x-form.field for="age_max" :label="__('curriculum.levels.age_max')"><x-form.input id="age_max" type="number" wire:model="age_max" /></x-form.field>
                    </div>
                    <x-button type="submit">{{ __('curriculum.levels.add_grade') }}</x-button>
                @endif
            </form>
        </section>
    </div>
</div>
