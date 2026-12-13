<x-layouts.portal :title="__('portal.dashboard.title')">
    <h1 class="text-3xl">{{ __('portal.dashboard.welcome', ['name' => $user->name]) }}</h1>

    <section aria-labelledby="school-context" class="mt-8 rounded-card bg-white p-6 shadow-soft ring-1 ring-ink/5">
        <h2 id="school-context" class="text-xl">{{ __('portal.dashboard.school_title') }}</h2>

        @if ($activeSchool)
            <p class="mt-2">{{ __('portal.dashboard.working_in') }} <strong>{{ $activeSchool->name }}</strong></p>
        @else
            <p class="mt-2 text-ink-muted">{{ $switchable->isEmpty() ? __('portal.dashboard.no_access') : __('portal.dashboard.choose') }}</p>
        @endif

        @if ($switchable->isNotEmpty() && ($user->isPlatformStaff() || $switchable->count() > 1))
            <form method="POST" action="{{ route('schools.switch') }}" class="mt-4 flex flex-wrap items-end gap-3">
                @csrf
                <div class="min-w-64 flex-1">
                    <label for="school" class="mb-1 block font-bold">{{ __('portal.dashboard.switch_label') }}</label>
                    <x-form.select id="school" name="school" required>
                        @foreach ($switchable as $school)
                            <option value="{{ $school->public_id }}" @selected($activeSchool?->id === $school->id)>{{ $school->name }}</option>
                        @endforeach
                    </x-form.select>
                </div>
                <x-button type="submit">{{ __('portal.dashboard.switch_button') }}</x-button>
            </form>
            @if ($user->isPlatformStaff())
                <p class="mt-3 text-sm text-ink-muted">{{ __('portal.dashboard.audited_note') }}</p>
            @endif
        @endif
    </section>

    <p class="mt-8 rounded-card bg-sun-100 p-4">{{ __('portal.dashboard.in_development') }}</p>
</x-layouts.portal>
