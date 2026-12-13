<div>
    <x-flash />

    <h1 class="text-3xl">{{ __('portal.classes.title') }}</h1>

    <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_24rem]">
        <section aria-labelledby="list-h">
            <h2 id="list-h" class="mb-3 text-xl">{{ __('portal.classes.list_title') }}</h2>
            @forelse ($classes as $class)
                <div class="mb-3 rounded-card bg-white p-4 shadow-soft ring-1 ring-ink/5" wire:key="class-{{ $class->public_id }}">
                    <p class="font-extrabold"><a href="{{ route('people.class', $class->public_id) }}" class="underline decoration-brand-500 decoration-2 underline-offset-4 hover:text-brand-800">{{ $class->name }}</a>@if ($class->stream) · {{ $class->stream }}@endif</p>
                    <p class="text-sm text-ink-muted">{{ $class->gradeLevel->name }} · {{ $class->academicYear->name }}@if ($class->capacity) · {{ __('portal.classes.capacity_of', ['count' => $class->capacity]) }}@endif</p>

                    <p class="mt-2 text-sm"><strong>{{ __('portal.classes.teachers') }}:</strong>
                        @php $assigned = $class->teacherAssignments->filter(fn ($a) => $a->ends_on === null || $a->ends_on->isFuture() || $a->ends_on->isToday()); @endphp
                        {{ $assigned->isEmpty() ? __('portal.classes.none') : $assigned->map(fn ($a) => $a->membership->user->name)->join(', ') }}</p>

                    @if ($canManage && $teachers->isNotEmpty())
                        <div class="mt-3 flex flex-wrap items-end gap-2">
                            <div class="min-w-48 flex-1">
                                <label for="teacher-{{ $class->public_id }}" class="sr-only">{{ __('portal.classes.assign_label') }}</label>
                                <x-form.select id="teacher-{{ $class->public_id }}" wire:model="teacher.{{ $class->public_id }}">
                                    <option value="">{{ __('portal.classes.choose_teacher') }}</option>
                                    @foreach ($teachers as $membership)<option value="{{ $membership->id }}">{{ $membership->user->name }}</option>@endforeach
                                </x-form.select>
                            </div>
                            <x-button type="button" variant="secondary" wire:click="assign('{{ $class->public_id }}')">{{ __('portal.classes.assign_button') }}</x-button>
                        </div>
                    @endif
                </div>
            @empty
                <p class="rounded-card bg-white p-6 text-ink-muted ring-1 ring-ink/5">{{ __('portal.classes.empty') }}</p>
            @endforelse
        </section>

        @if ($canManage)
            <section aria-labelledby="create-h" class="h-fit rounded-card bg-white p-6 shadow-soft ring-1 ring-ink/5">
                <h2 id="create-h" class="text-xl">{{ __('portal.classes.create_title') }}</h2>

                @if ($years->isEmpty())
                    <p class="mt-3 text-ink-muted">{{ __('portal.classes.no_years') }}</p>
                @elseif ($grades->isEmpty())
                    <p class="mt-3 text-ink-muted">{{ __('portal.classes.no_grades') }}</p>
                @else
                    <form wire:submit="create" class="mt-4 space-y-4">
                        <x-form.field for="academic_year" :label="__('portal.classes.fields.year')">
                            <x-form.select id="academic_year" wire:model="academic_year" required>
                                <option value="">{{ __('portal.select') }}</option>
                                @foreach ($years as $year)<option value="{{ $year->id }}">{{ $year->name }}</option>@endforeach
                            </x-form.select>
                        </x-form.field>
                        <x-form.field for="grade_level" :label="__('portal.classes.fields.grade')">
                            <x-form.select id="grade_level" wire:model="grade_level" required>
                                <option value="">{{ __('portal.select') }}</option>
                                @foreach ($grades as $grade)<option value="{{ $grade->id }}">{{ $grade->name }}</option>@endforeach
                            </x-form.select>
                        </x-form.field>
                        <x-form.field for="name" :label="__('portal.classes.fields.name')"><x-form.input id="name" wire:model="name" required /></x-form.field>
                        <x-form.field for="stream" :label="__('portal.classes.fields.stream')"><x-form.input id="stream" wire:model="stream" /></x-form.field>
                        <x-form.field for="capacity" :label="__('portal.classes.fields.capacity')"><x-form.input id="capacity" type="number" min="1" wire:model="capacity" /></x-form.field>
                        <x-button type="submit" class="w-full">{{ __('portal.classes.create_button') }}</x-button>
                    </form>
                @endif
            </section>
        @endif
    </div>
</div>
