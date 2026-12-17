@php
    $notifications = app(\App\Modules\Portal\Services\DashboardPanels::class)->recentNotifications($user);
    $tz = config('akabago.display_timezone');
@endphp
<x-layouts.portal :title="__('portal.dashboard.title')">
    @php
        $heroTone = match (true) {
            isset($panels['platform']) => 'brand',
            isset($panels['content']) => 'magic',
            isset($panels['school']) => 'learn',
            isset($panels['teacher']) => 'grow',
            default => 'coral',
        };
    @endphp
    <x-ui.hero :tone="$heroTone">
        <h1 class="text-3xl text-white">{{ __('portal.dashboard.welcome', ['name' => $user->name]) }}</h1>
        <p class="mt-1 text-white/85">{{ __('portal.home.subtitle') }}</p>
        <div class="mt-5" role="group" aria-label="{{ __('portal.home.quick') }}">
            @isset($panels['guardian'])
                @if ($panels['guardian']['children'] !== [])
                    <x-button :href="route('guardian.learn')" variant="accent" class="!min-h-11"><x-icon name="gamepad-2" />{{ __('portal.home.guardian.learn') }}</x-button>
                @endif
            @elseif (isset($panels['school']))
                <x-button :href="route('schools.classes')" variant="accent" class="!min-h-11"><x-icon name="plus" />{{ __('portal.classes.create_button') }}</x-button>
            @elseif (isset($panels['content']))
                <x-button :href="route('content.library')" variant="accent" class="!min-h-11"><x-icon name="layers" />{{ __('portal.nav.content') }}</x-button>
            @elseif (isset($panels['platform']))
                <x-button :href="route('reports')" variant="accent" class="!min-h-11"><x-icon name="chart-column" />{{ __('portal.nav.reports') }}</x-button>
            @elseif (isset($panels['teacher']))
                <x-button :href="route('schools.my-classes')" variant="accent" class="!min-h-11"><x-icon name="graduation-cap" />{{ __('portal.nav.my_classes') }}</x-button>
            @endif
        </div>
        <x-slot:art>
            <x-art.kanyana class="absolute bottom-0 right-0 h-36 w-auto" />
        </x-slot:art>
    </x-ui.hero>

    {{-- School context: plain when settled; form only when switching matters --}}
    @if ($activeSchool || $switchable->isNotEmpty() || $panels === [])
        <section aria-labelledby="school-context" class="mt-6">
            <h2 id="school-context" class="sr-only">{{ __('portal.dashboard.school_title') }}</h2>
            @if ($activeSchool && ! ($switchable->isNotEmpty() && ($user->isPlatformStaff() || $switchable->count() > 1)))
                <p class="text-sm text-ink-muted">{{ __('portal.dashboard.working_in') }} <span class="font-extrabold text-ink">{{ $activeSchool->name }}</span></p>
            @elseif (! $activeSchool)
                <p class="text-ink-muted">{{ $switchable->isEmpty() ? __('portal.dashboard.no_access') : __('portal.dashboard.choose') }}</p>
            @endif

            @if ($switchable->isNotEmpty() && ($user->isPlatformStaff() || $switchable->count() > 1))
                <form method="POST" action="{{ route('schools.switch') }}" class="flex flex-wrap items-end gap-3 rounded-card border border-line bg-white p-4">
                    @csrf
                    <div class="min-w-64 flex-1">
                        <label for="school" class="mb-1 block text-sm font-bold">{{ __('portal.dashboard.switch_label') }}</label>
                        <x-form.select id="school" name="school" required>
                            @foreach ($switchable as $school)<option value="{{ $school->public_id }}" @selected($activeSchool?->id === $school->id)>{{ $school->name }}</option>@endforeach
                        </x-form.select>
                    </div>
                    <x-button type="submit" variant="secondary">{{ __('portal.dashboard.switch_button') }}</x-button>
                    @if ($user->isPlatformStaff())<p class="basis-full text-xs text-ink-muted">{{ __('portal.dashboard.audited_note') }}</p>@endif
                </form>
            @endif
        </section>
    @endif

    @if ($twoFactorOff)
        <aside class="mt-4 flex flex-wrap items-center gap-3 rounded-card border border-sun-300 bg-sun-50 px-4 py-3" role="note" aria-label="{{ __('portal.home.attention') }}">
            <x-icon name="shield-check" class="size-5 text-sun-700" />
            <p class="min-w-0 flex-1 text-sm font-bold">{{ __('portal.home.mfa_nudge') }}</p>
            <x-button :href="route('security')" variant="secondary" class="!min-h-11">{{ __('portal.home.mfa_button') }}</x-button>
        </aside>
    @endif

    {{-- ===================== Platform ===================== --}}
    @isset($panels['platform'])
        @php $p = $panels['platform']; @endphp
        <section class="mt-10" aria-labelledby="p-platform">
            <h2 id="p-platform" class="text-xl">{{ __('portal.home.platform.title') }}</h2>
            <dl class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-5">
                <x-ui.stat icon="school" tone="brand" :label="__('portal.home.platform.schools')" :value="$p['schools']" :href="route('schools.index')" />
                <x-ui.stat icon="users" tone="learn" :label="__('portal.home.platform.accounts')" :value="$p['accounts']" :href="route('admin.users')" />
                <x-ui.stat icon="triangle-alert" :tone="$p['suspended'] > 0 ? 'coral' : 'brand'" :label="__('portal.home.platform.suspended')" :value="$p['suspended']" :href="route('admin.users', ['status' => 'suspended'])" />
                <x-ui.stat icon="baby" tone="grow" :label="__('portal.home.platform_extra.learners')" :value="$p['learners']" :href="route('reports')" />
                <x-ui.stat icon="graduation-cap" tone="magic" :label="__('portal.home.platform_extra.classes')" :value="$p['classes']" :href="route('reports')" />
            </dl>
            <div class="mt-4 grid gap-4 lg:grid-cols-5">
                <x-ui.panel :title="__('portal.home.platform_extra.per_school')" icon="school" tone="brand" class="lg:col-span-3">
                    @if ($p['per_school'] === [])<x-ui.empty>{{ __('portal.schools.empty') }}</x-ui.empty>@else<x-ui.bars :rows="$p['per_school']" tone="rainbow" />@endif
                </x-ui.panel>
                <x-ui.panel :title="__('portal.home.platform_extra.recent')" icon="history" tone="coral" class="lg:col-span-2">
                    <x-slot:action><a href="{{ route('admin.audit') }}" class="font-bold text-brand-700 hover:underline">{{ __('portal.home.view_all') }}</a></x-slot:action>
                    <ul class="divide-y divide-line">
                        @forelse ($p['recent'] as $r)
                            <li class="flex items-center justify-between gap-3 py-2.5 text-sm">
                                <code class="truncate font-mono text-xs text-ink">{{ $r['action'] }}</code>
                                <time class="shrink-0 text-xs text-ink-muted" datetime="{{ $r['at']->utc()->toIso8601String() }}">{{ $r['at']->setTimezone($tz)->diffForHumans(short: true) }}</time>
                            </li>
                        @empty
                            <li class="py-2 text-sm text-ink-muted">{{ __('portal.audit.empty') }}</li>
                        @endforelse
                    </ul>
                </x-ui.panel>
            </div>
                    <div class="mt-4 grid gap-4 lg:grid-cols-3">
                <x-ui.panel :title="__('portal.home.charts.people')" icon="users" tone="magic">
                    <x-ui.donut :rows="$p['people']" :label="__('portal.home.charts.people')" />
                </x-ui.panel>
                <x-ui.panel :title="__('portal.home.charts.joined_trend')" icon="trending-up" tone="grow">
                    <x-ui.trend :rows="$p['joined']" tone="grow" :label="__('portal.home.charts.joined_trend')" />
                </x-ui.panel>
                <x-ui.panel :title="__('portal.home.charts.activity')" icon="activity" tone="learn">
                    <x-ui.trend :rows="$p['activity']" tone="brand" :label="__('portal.home.charts.activity')" />
                </x-ui.panel>
            </div>
        </section>
    @endisset

    {{-- ===================== Content ===================== --}}
    @isset($panels['content'])
        @php $c = $panels['content']; @endphp
        <section class="mt-10" aria-labelledby="p-content">
            <h2 id="p-content" class="text-xl">{{ __('portal.home.content.title') }}</h2>
            <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 {{ $c['activity_drafts'] !== null ? 'lg:grid-cols-5' : '' }}">
                <x-ui.stat icon="eye" tone="sun" :label="__('portal.home.content.in_review')" :value="$c['in_review']" :href="route('content.library')" />
                <x-ui.stat icon="pencil" tone="learn" :label="__('portal.home.content.drafts')" :value="$c['drafts']" />
                <x-ui.stat icon="circle-check" tone="grow" :label="__('portal.home.content.published')" :value="$c['published']" />
                @if ($c['activity_drafts'] !== null)
                    <x-ui.stat icon="gamepad-2" tone="coral" :label="__('portal.home.content.activity_drafts')" :value="$c['activity_drafts']" :href="route('activities.library')" />
                    <x-ui.stat icon="circle-check" tone="magic" :label="__('portal.home.content.activities_published')" :value="$c['activities_published']" />
                @endif
            </dl>
            <x-ui.panel :title="__('portal.home.content_extra.waiting')" icon="clock" tone="sun" class="mt-4">
                <x-slot:action><a href="{{ route('content.library') }}" class="font-bold text-brand-700 hover:underline">{{ __('portal.home.content.open') }}</a></x-slot:action>
                @if ($c['waiting'] === [])
                    <p class="text-sm text-ink-muted">{{ __('portal.home.content_extra.nothing_waiting') }}</p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($c['waiting'] as $w)
                            <li class="flex min-h-12 items-center justify-between gap-3 py-2">
                                <span class="min-w-0">
                                    <span class="block truncate font-extrabold">{{ $w['title'] }}</span>
                                    <span class="text-xs text-ink-muted">{{ $w['code'] }} · {{ __('portal.home.content_extra.version', ['n' => $w['version']]) }}</span>
                                </span>
                                <a href="{{ route('content.item', $w['item']) }}" class="shrink-0 text-sm font-extrabold text-brand-700 hover:underline">{{ __('portal.home.content_extra.review') }}</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.panel>
            <div class="mt-4 grid gap-4 lg:grid-cols-2">
                <x-ui.panel :title="__('portal.home.content_extra.status')" icon="layers" tone="magic">
                    <x-ui.donut :label="__('portal.home.content_extra.status')" :rows="collect($c['status_bars'])->zip(['learn', 'sun', 'magic', 'grow'])->map(fn ($z) => $z[0] + ['tone' => $z[1]])->all()" />
                </x-ui.panel>
                <x-ui.panel :title="__('portal.home.charts.published')" icon="trending-up" tone="grow">
                    <x-ui.trend :rows="$c['published_months']" tone="magic" :label="__('portal.home.charts.published')" />
                </x-ui.panel>
            </div>
        </section>
    @endisset

    {{-- ===================== School admin ===================== --}}
    @isset($panels['school'])
        @php $s = $panels['school']; $done = collect($s['steps'])->where('done', true)->count(); $total = count($s['steps']); @endphp
        <section class="mt-10" aria-labelledby="p-school">
            <h2 id="p-school" class="text-xl">{{ __('portal.home.school.title') }}</h2>
            <dl class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
                <x-ui.stat icon="graduation-cap" tone="brand" :label="__('portal.home.school.classes')" :value="$s['classes']" :href="route('schools.classes')" />
                <x-ui.stat icon="users" tone="grow" :label="__('portal.home.school.teachers')" :value="$s['teachers']" :href="route('schools.staff')" />
                <x-ui.stat icon="baby" tone="coral" :label="__('portal.home.school.enrolled')" :value="$s['enrolled']" :href="route('reports')" />
                <x-ui.stat icon="mail" tone="sun" :label="__('portal.home.school.invited')" :value="$s['invited']" />
            </dl>
            <div class="mt-4 grid gap-4 lg:grid-cols-5">
                <x-ui.panel :title="__('portal.home.school_extra.per_class')" icon="graduation-cap" tone="learn" class="lg:col-span-3">
                    <x-slot:action><a href="{{ route('reports') }}" class="font-bold text-brand-700 hover:underline">{{ __('portal.nav.reports') }}</a></x-slot:action>
                    @if ($s['per_class'] === [])
                        <p class="text-sm text-ink-muted">{{ __('portal.classes.empty') }}</p>
                    @else
                        <x-ui.bars :rows="$s['per_class']" tone="rainbow" />
                    @endif
                    <h3 class="mb-2 mt-6 text-sm font-bold text-ink-muted">{{ __('portal.home.school_extra.months') }}</h3>
                    <x-ui.trend :rows="$s['months']" tone="grow" :label="__('portal.home.school_extra.months')" />
                </x-ui.panel>
                <x-ui.panel :title="__('portal.home.school.setup', ['done' => $done, 'total' => $total])" icon="list-checks" tone="grow" class="lg:col-span-2" id="setup-steps">
                    <svg viewBox="0 0 100 4" preserveAspectRatio="none" class="mb-4 h-1.5 w-full" role="img" aria-label="{{ $done }} / {{ $total }}"><rect width="100" height="4" rx="2" fill="#E2E8F0" /><rect width="{{ (int) round($done / max(1, $total) * 100) }}" height="4" rx="2" fill="#16A34A" /></svg>
                    <ol class="space-y-0.5">
                        @foreach ($s['steps'] as $step)
                            <li class="flex items-center gap-3">
                                <span aria-hidden="true" @class(['grid size-5 shrink-0 place-items-center rounded-full text-[0.65rem]', 'bg-grow-600 text-white' => $step['done'], 'border border-ink/20' => ! $step['done']])>@if ($step['done'])✓@endif</span>
                                <a href="{{ route($step['route']) }}" @class(['flex min-h-10 flex-1 items-center text-sm font-bold hover:underline', 'text-ink-muted line-through' => $step['done'], 'text-brand-700' => ! $step['done']])>{{ __($step['label']) }}</a>
                                <span class="sr-only">{{ $step['done'] ? __('portal.home.done') : __('portal.home.todo') }}</span>
                            </li>
                        @endforeach
                    </ol>
                    @if ($done === $total)<p class="mt-3 text-sm font-bold text-grow-700">{{ __('portal.home.school_extra.checklist_done') }}</p>@endif
                </x-ui.panel>
            </div>
                    <x-ui.panel :title="__('portal.home.charts.invitations')" icon="mail" tone="sun" class="mt-4">
                <x-ui.donut :rows="$s['invitations']" :label="__('portal.home.charts.invitations')" />
            </x-ui.panel>
        </section>
    @endisset

    {{-- ===================== Teachers ===================== --}}
    @isset($panels['teacher'])
        @php $t = $panels['teacher']; @endphp
        <section class="mt-10" aria-labelledby="p-teacher">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 id="p-teacher" class="text-xl">{{ __('portal.home.teacher.title') }}</h2>
                <p class="text-sm text-ink-muted">
                    <span class="font-extrabold text-ink tabular-nums">{{ $t['learners'] }}</span> {{ __('portal.home.teacher_extra.learners') }}
                    <span class="mx-2 text-line" aria-hidden="true">·</span>
                    <span class="font-extrabold text-ink tabular-nums">{{ count($t['classes']) }}</span> {{ __('portal.home.teacher_extra.classes') }}
                </p>
            </div>
            @if ($t['classes'] === [])
                <x-ui.empty class="mt-4">{{ __('portal.my_classes.empty') }}</x-ui.empty>
            @else
                @if ($t['learners'] > 0)
                    <x-ui.panel :title="__('portal.home.charts.split')" icon="chart-pie" tone="grow" class="mt-4">
                        <x-ui.donut :rows="$t['split']" :label="__('portal.home.charts.split')" />
                    </x-ui.panel>
                @endif
                <ul class="mt-4 divide-y divide-line rounded-card border border-line bg-white">
                    @foreach ($t['classes'] as $class)
                        <li>
                            <a href="{{ route('people.class', $class['id']) }}" class="flex min-h-14 items-center gap-4 px-4 py-3 hover:bg-surface focus-visible:bg-surface">
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-extrabold">{{ $class['name'] }}</span>
                                    <span class="text-sm text-ink-muted">{{ $class['grade'] }} · {{ $class['year'] }}</span>
                                </span>
                                <span class="text-right">
                                    <span class="block text-xl font-black tabular-nums leading-none">{{ $class['learners'] }}</span>
                                    <span class="text-xs text-ink-muted">{{ trans_choice('portal.home.teacher.learners', $class['learners'], ['count' => $class['learners']]) }}</span>
                                </span>
                                <span class="sr-only">{{ __('portal.home.teacher.roster') }}</span>
                                <x-icon name="chevron-right" class="size-4 text-ink-muted" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endisset

    {{-- ===================== Family ===================== --}}
    @isset($panels['guardian'])
        @php $g = $panels['guardian']; @endphp
        <section class="mt-10" aria-labelledby="p-guardian">
            <h2 id="p-guardian" class="text-xl">{{ __('portal.home.guardian.title') }}</h2>
            @if (($g['paused'] ?? 0) > 0)
                <p role="status" class="mt-3 flex items-start gap-2 text-sm font-bold text-sun-700"><x-icon name="info" class="mt-0.5 size-4 shrink-0" />{{ trans_choice('people.caregivers.paused', $g['paused'], ['count' => $g['paused']]) }}</p>
            @endif
            @if ($g['children'] !== [])
                <ul class="mt-4 divide-y divide-line rounded-card border border-line bg-white">
                    @foreach ($g['children'] as $child)
                        <li>
                            <a href="{{ route('people.child', $child['id']) }}" class="flex min-h-16 items-center gap-3 px-4 py-3 hover:bg-surface focus-visible:bg-surface">
                                <x-ui.avatar :name="$child['name']" />
                                <span class="min-w-0 flex-1">
                                    <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                        <span class="truncate font-extrabold">{{ $child['name'] }}</span>
                                        <span class="text-xs font-bold text-ink-muted">{{ $child['primary'] ? __('portal.home.family.guardian') : __('portal.home.family.limited') }}</span>
                                        @if ($child['archived'])<span class="text-xs font-bold text-coral-700">{{ __('people.status.archived') }}</span>@endif
                                    </span>
                                    <span class="mt-0.5 block truncate text-sm text-ink-muted">
                                        {{ $child['class'] ? __('portal.home.family.class', ['class' => $child['class'], 'school' => $child['school']]) : __('portal.home.family.no_class') }}
                                        ·
                                        @if (! $child['progress_visible']){{ __('portal.home.family.progress_hidden') }}
                                        @elseif ($child['plays'] === 0){{ __('portal.home.family.never') }}
                                        @else{{ __('portal.home.family.last_played', ['date' => $child['last_played']->setTimezone($tz)->format('Y-m-d')]) }} · {{ trans_choice('portal.home.family.plays', $child['plays'], ['count' => $child['plays']]) }}
                                        @endif
                                    </span>
                                </span>
                                @if ($child['weekly'] !== [] && $child['plays'] > 0)<x-ui.spark :rows="$child['weekly']" tone="coral" :label="__('portal.home.charts.plays')" class="hidden sm:block" />@endif
                                <span class="sr-only">{{ __('portal.home.guardian.open') }}</span>
                                <x-icon name="chevron-right" class="size-4 text-ink-muted" />
                            </a>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-3"><a href="{{ route('people.children') }}" class="text-sm font-bold text-brand-700 hover:underline">{{ __('portal.home.guardian.all') }}</a></p>
            @else
                <x-ui.empty class="mt-4">{{ __('portal.home.guardian.empty_paused') }}</x-ui.empty>
                <p class="text-center"><a href="{{ route('people.children') }}" class="text-sm font-bold text-brand-700 hover:underline">{{ __('portal.home.guardian.all') }}</a></p>
            @endif
        </section>
    @endisset

    {{-- ===================== Notifications ===================== --}}
    @if ($panels !== [])
        <section class="mt-10" aria-labelledby="p-notes">
            <div class="mb-3 flex items-baseline justify-between gap-3">
                <h2 id="p-notes" class="text-xl">{{ __('portal.home.notifications_panel') }}</h2>
                <a href="{{ route('notifications') }}" class="text-sm font-bold text-brand-700 hover:underline">{{ __('portal.home.view_all') }}</a>
            </div>
            @if ($notifications === [])
                <p class="text-sm text-ink-muted">{{ __('portal.home.no_notifications') }}</p>
            @else
                <ul class="divide-y divide-line rounded-card border border-line bg-white">
                    @foreach ($notifications as $n)
                        <li class="flex items-start gap-3 px-4 py-3">
                            <span aria-hidden="true" @class(['mt-1.5 size-2 shrink-0 rounded-full', 'bg-brand-600' => ! $n['read'], 'bg-line' => $n['read']])></span>
                            <p class="min-w-0 flex-1 text-sm {{ $n['read'] ? 'text-ink-muted' : 'font-extrabold' }}">{{ $n['text'] }}</p>
                            <time class="shrink-0 text-xs text-ink-muted" datetime="{{ $n['at']->utc()->toIso8601String() }}">{{ $n['at']->setTimezone($tz)->diffForHumans(short: true) }}</time>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif

    @if ($panels === [])
        <x-ui.empty class="mt-10">{{ __('portal.home.empty') }}</x-ui.empty>
    @endif
</x-layouts.portal>
