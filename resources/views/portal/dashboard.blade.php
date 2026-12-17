<x-layouts.portal :title="__('portal.dashboard.title')">
    <h1 class="text-3xl">{{ __('portal.dashboard.welcome', ['name' => $user->name]) }}</h1>

    @if ($activeSchool || $switchable->isNotEmpty() || $panels === [])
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
    @endif

    @if ($twoFactorOff)
        <p class="mt-6 flex flex-wrap items-center gap-3 rounded-card bg-sun-100 p-4">
            <span class="flex-1">{{ __('portal.home.mfa_nudge') }}</span>
            <x-button :href="route('security')" variant="secondary">{{ __('portal.home.mfa_button') }}</x-button>
        </p>
    @endif

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        @isset($panels['guardian'])
            <section aria-labelledby="p-guardian" class="rounded-card bg-white p-6 shadow-soft ring-1 ring-ink/5 lg:col-span-2">
                <h2 id="p-guardian" class="text-xl">{{ __('portal.home.guardian.title') }}</h2>
                <ul class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($panels['guardian']['children'] as $child)
                        <li class="flex items-center justify-between gap-3 rounded-card bg-brand-50 p-4">
                            <span class="font-extrabold">{{ $child['name'] }} @if ($child['archived'])<x-badge tone="coral">{{ __('people.status.archived') }}</x-badge>@endif</span>
                            <a href="{{ route('people.child', $child['id']) }}" class="font-bold text-brand-800 underline underline-offset-4">{{ __('portal.home.guardian.open') }}</a>
                        </li>
                    @endforeach
                </ul>
                @if (($panels['guardian']['paused'] ?? 0) > 0)
                    <p role="status" class="mt-4 rounded-card bg-sun-100 p-4 font-bold">{{ trans_choice('people.caregivers.paused', $panels['guardian']['paused'], ['count' => $panels['guardian']['paused']]) }}</p>
                @endif
                @if ($panels['guardian']['children'] !== [])
                <p class="mt-4 flex flex-wrap gap-3">
                    <x-button :href="route('guardian.learn')">{{ __('portal.home.guardian.learn') }}</x-button>
                    <x-button :href="route('people.children')" variant="secondary">{{ __('portal.home.guardian.all') }}</x-button>
                </p>
                @endif
            </section>
        @endisset

        @isset($panels['teacher'])
            <section aria-labelledby="p-teacher" class="rounded-card bg-white p-6 shadow-soft ring-1 ring-ink/5">
                <h2 id="p-teacher" class="text-xl">{{ __('portal.home.teacher.title') }}</h2>
                <ul class="mt-4 space-y-3">
                    @forelse ($panels['teacher']['classes'] as $class)
                        <li class="flex items-center justify-between gap-3 rounded-card bg-learn-100 p-4">
                            <span><span class="font-extrabold">{{ $class['name'] }}</span>
                                <span class="block text-sm text-ink-muted">{{ $class['grade'] }} · {{ $class['year'] }} · {{ trans_choice('portal.home.teacher.learners', $class['learners'], ['count' => $class['learners']]) }}</span></span>
                            <a href="{{ route('people.class', $class['id']) }}" class="font-bold text-brand-800 underline underline-offset-4">{{ __('portal.home.teacher.roster') }}</a>
                        </li>
                    @empty
                        <li class="text-ink-muted">{{ __('portal.my_classes.empty') }}</li>
                    @endforelse
                </ul>
            </section>
        @endisset

        @isset($panels['school'])
            @php $school = $panels['school']; $done = collect($school['steps'])->where('done', true)->count(); @endphp
            <section aria-labelledby="p-school" class="rounded-card bg-white p-6 shadow-soft ring-1 ring-ink/5">
                <h2 id="p-school" class="text-xl">{{ __('portal.home.school.title') }}</h2>
                <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach (['classes', 'teachers', 'enrolled', 'invited'] as $k)
                        <div class="rounded-card bg-surface p-3 text-center ring-1 ring-line"><dt class="text-xs font-bold text-ink-muted">{{ __('portal.home.school.'.$k) }}</dt><dd class="text-2xl font-black">{{ $school[$k] }}</dd></div>
                    @endforeach
                </dl>
                <h3 class="mt-5 text-base">{{ __('portal.home.school.setup', ['done' => $done, 'total' => count($school['steps'])]) }}</h3>
                <ol class="mt-2 space-y-1">
                    @foreach ($school['steps'] as $step)
                        <li class="flex items-center gap-2">
                            <span aria-hidden="true" @class(['grid size-6 shrink-0 place-items-center rounded-full text-xs font-black', 'bg-grow-600 text-white' => $step['done'], 'border-2 border-ink/25' => ! $step['done']])>@if ($step['done'])✓@endif</span>
                            <a href="{{ route($step['route']) }}" @class(['font-bold underline underline-offset-4', 'text-ink-muted line-through' => $step['done'], 'text-brand-800' => ! $step['done']])>{{ __($step['label']) }}</a>
                            <span class="sr-only">{{ $step['done'] ? __('portal.home.done') : __('portal.home.todo') }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endisset

        @isset($panels['content'])
            @php $c = $panels['content']; @endphp
            <section aria-labelledby="p-content" class="rounded-card bg-white p-6 shadow-soft ring-1 ring-ink/5">
                <h2 id="p-content" class="text-xl">{{ __('portal.home.content.title') }}</h2>
                <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <div class="rounded-card bg-sun-100 p-3 text-center"><dt class="text-xs font-bold">{{ __('portal.home.content.in_review') }}</dt><dd class="text-2xl font-black">{{ $c['in_review'] }}</dd></div>
                    <div class="rounded-card bg-surface p-3 text-center ring-1 ring-line"><dt class="text-xs font-bold text-ink-muted">{{ __('portal.home.content.drafts') }}</dt><dd class="text-2xl font-black">{{ $c['drafts'] }}</dd></div>
                    <div class="rounded-card bg-surface p-3 text-center ring-1 ring-line"><dt class="text-xs font-bold text-ink-muted">{{ __('portal.home.content.published') }}</dt><dd class="text-2xl font-black">{{ $c['published'] }}</dd></div>
                    @if ($c['activity_drafts'] !== null)
                        <div class="rounded-card bg-surface p-3 text-center ring-1 ring-line"><dt class="text-xs font-bold text-ink-muted">{{ __('portal.home.content.activity_drafts') }}</dt><dd class="text-2xl font-black">{{ $c['activity_drafts'] }}</dd></div>
                        <div class="rounded-card bg-surface p-3 text-center ring-1 ring-line"><dt class="text-xs font-bold text-ink-muted">{{ __('portal.home.content.activities_published') }}</dt><dd class="text-2xl font-black">{{ $c['activities_published'] }}</dd></div>
                    @endif
                </dl>
                <p class="mt-4"><x-button :href="route('content.library')" variant="secondary">{{ __('portal.home.content.open') }}</x-button></p>
            </section>
        @endisset

        @isset($panels['platform'])
            @php $p = $panels['platform']; @endphp
            <section aria-labelledby="p-platform" class="rounded-card bg-white p-6 shadow-soft ring-1 ring-ink/5">
                <h2 id="p-platform" class="text-xl">{{ __('portal.home.platform.title') }}</h2>
                <dl class="mt-4 grid grid-cols-3 gap-3">
                    @foreach (['schools', 'accounts', 'suspended'] as $k)
                        <div class="rounded-card bg-surface p-3 text-center ring-1 ring-line"><dt class="text-xs font-bold text-ink-muted">{{ __('portal.home.platform.'.$k) }}</dt><dd class="text-2xl font-black">{{ $p[$k] }}</dd></div>
                    @endforeach
                </dl>
                <p class="mt-4 flex flex-wrap gap-3">
                    <x-button :href="route('schools.index')" variant="secondary">{{ __('portal.nav.schools') }}</x-button>
                    <x-button :href="route('admin.users')" variant="secondary">{{ __('portal.nav.users') }}</x-button>
                </p>
            </section>
        @endisset
    </div>

    @if ($panels === [])
        <p class="mt-8 rounded-card bg-white p-6 text-ink-muted ring-1 ring-ink/5">{{ __('portal.home.empty') }}</p>
    @endif
</x-layouts.portal>
