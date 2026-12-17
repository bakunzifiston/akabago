<div class="tone-grow">
    <x-ui.page-header icon="chart-column" tone="grow">{{ __('portal.reports.title') }}</x-ui.page-header>
    <p class="mt-2 max-w-3xl text-ink-muted">{{ __('portal.reports.intro') }}</p>

    @if ($platform)
        <section class="mt-10" aria-labelledby="rp-platform">
            <div class="flex flex-wrap items-baseline justify-between gap-3">
                <h2 id="rp-platform" class="text-xl">{{ __('portal.reports.platform_title') }}</h2>
                <a href="{{ route('reports.export', 'platform') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-extrabold text-brand-700 hover:underline"><x-icon name="download" class="size-4" />{{ __('portal.reports.download') }}</a>
            </div>
            <dl class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
                <x-ui.stat tone="brand" :label="__('portal.reports.cols.schools')" :value="$platform['totals']['schools']" />
                <x-ui.stat tone="brand" :label="__('portal.reports.cols.teachers')" :value="$platform['totals']['teachers']" />
                <x-ui.stat tone="brand" :label="__('portal.reports.cols.classes')" :value="$platform['totals']['classes']" />
                <x-ui.stat tone="brand" :label="__('portal.reports.cols.enrolled')" :value="$platform['totals']['enrolled']" />
            </dl>
            <div class="mt-4 overflow-x-auto rounded-card border border-line bg-white">
                <table class="min-w-full text-left text-sm">
                    <caption class="sr-only">{{ __('portal.reports.platform_title') }}</caption>
                    <thead class="border-b border-line text-xs uppercase tracking-wide text-ink-muted"><tr>
                        <th scope="col" class="px-4 py-3 font-bold">{{ __('portal.reports.cols.school') }}</th>
                        @foreach (['admins', 'teachers', 'classes', 'enrolled', 'families', 'invited'] as $k)<th scope="col" class="px-4 py-3 text-right font-bold">{{ __('portal.reports.cols.'.$k) }}</th>@endforeach
                    </tr></thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($platform['rows'] as $r)
                            <tr>
                                <th scope="row" class="px-4 py-3 font-extrabold">{{ $r['name'] }} @if ($r['status'] !== 'active')<x-badge tone="coral">{{ $r['status'] }}</x-badge>@endif</th>
                                @foreach (['admins', 'teachers', 'classes', 'enrolled', 'families', 'invited'] as $k)<td class="px-4 py-3 text-right tabular-nums">{{ $r[$k] }}</td>@endforeach
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-6 text-ink-muted">{{ __('portal.schools.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot class="border-t border-line font-extrabold"><tr>
                        <th scope="row" class="px-4 py-3">{{ __('portal.reports.all_schools') }}</th>
                        @foreach (['admins', 'teachers', 'classes', 'enrolled', 'families', 'invited'] as $k)<td class="px-4 py-3 text-right tabular-nums">{{ $platform['totals'][$k] }}</td>@endforeach
                    </tr></tfoot>
                </table>
            </div>
            <p class="mt-3 text-sm text-ink-muted">{{ __('portal.reports.accounts', ['active' => $platform['accounts']['active'], 'suspended' => $platform['accounts']['suspended']]) }}</p>
        </section>
    @endif

    @if ($school)
        @php
            $invRows = collect($school['invitations'])->map(fn (int $n, string $status): array => ['label' => __('portal.reports.inv.'.$status), 'value' => $n])->values()->all();
            $monthRows = collect($school['months'])->map(fn (int $n, string $month): array => ['label' => substr($month, 5), 'value' => $n])->values()->all();
        @endphp
        <section class="mt-12" aria-labelledby="rp-school">
            <div class="flex flex-wrap items-baseline justify-between gap-3">
                <h2 id="rp-school" class="text-xl">{{ __('portal.reports.school_title', ['school' => $school['school']]) }}</h2>
                <a href="{{ route('reports.export', 'school') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-extrabold text-brand-700 hover:underline"><x-icon name="download" class="size-4" />{{ __('portal.reports.download') }}</a>
            </div>
            <dl class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-5">
                <x-ui.stat tone="learn" :label="__('portal.reports.cols.classes')" :value="$school['headline']['classes']" />
                <x-ui.stat tone="learn" :label="__('portal.reports.cols.teachers')" :value="$school['headline']['teachers']" />
                <x-ui.stat tone="learn" :label="__('portal.reports.cols.admins')" :value="$school['headline']['admins']" />
                <x-ui.stat tone="learn" :label="__('portal.reports.cols.enrolled')" :value="$school['headline']['enrolled']" />
                <x-ui.stat tone="learn" :label="__('portal.reports.cols.invited')" :value="$school['headline']['invited']" />
            </dl>

            <h3 class="mt-8 text-base font-extrabold">{{ __('portal.reports.by_class') }}</h3>
            <div class="mt-3 overflow-x-auto rounded-card border border-line bg-white">
                <table class="min-w-full text-left text-sm">
                    <caption class="sr-only">{{ __('portal.reports.by_class') }}</caption>
                    <thead class="border-b border-line text-xs uppercase tracking-wide text-ink-muted"><tr>
                        <th scope="col" class="px-4 py-3 font-bold">{{ __('portal.reports.cols.class') }}</th>
                        <th scope="col" class="px-4 py-3 font-bold">{{ __('portal.reports.cols.teachers_names') }}</th>
                        <th scope="col" class="px-4 py-3 text-right font-bold">{{ __('portal.reports.cols.enrolled') }}</th>
                        <th scope="col" class="px-4 py-3 text-right font-bold">{{ __('portal.reports.cols.capacity') }}</th>
                    </tr></thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($school['classes'] as $c)
                            <tr>
                                <th scope="row" class="px-4 py-3 font-extrabold">{{ $c['name'] }}<span class="block text-xs font-normal text-ink-muted">{{ $c['level'] }} · {{ $c['year'] }}</span></th>
                                <td class="px-4 py-3">{{ $c['teachers'] !== '' ? $c['teachers'] : __('portal.classes.none') }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $c['enrolled'] }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $c['capacity'] ? __('portal.reports.of', ['enrolled' => $c['enrolled'], 'capacity' => $c['capacity']]) : '–' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-6 text-ink-muted">{{ __('portal.classes.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-8 grid gap-6 lg:grid-cols-2">
                <x-ui.panel :title="__('portal.reports.invitations')" tone="coral">
                    <x-ui.bars :rows="$invRows" tone="coral" />
                </x-ui.panel>
                <x-ui.panel :title="__('portal.reports.months')" tone="grow">
                    <x-ui.columns :rows="$monthRows" tone="grow" />
                </x-ui.panel>
            </div>
        </section>
    @endif

    <p class="mt-10 max-w-3xl text-sm text-ink-muted">{{ __('portal.reports.not_included') }}</p>
</div>
