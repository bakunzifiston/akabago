<div class="tone-magic">
    <x-ui.page-header icon="book-open" tone="magic">{{ __('curriculum.browser.title') }}</x-ui.page-header>
    <p class="mt-2 max-w-2xl text-ink-muted">{{ __('curriculum.browser.intro') }}</p>
    @if ($canManage)<p class="mt-2"><a href="{{ route('curriculum.manage') }}" class="font-bold text-brand-800 underline underline-offset-4">{{ __('curriculum.browser.manage_link') }}</a></p>@endif

    @if ($frameworks->isEmpty())
        <p class="mt-8 rounded-card bg-white p-6 text-ink-muted ring-1 ring-ink/5">{{ __('curriculum.browser.none') }}</p>
    @else
        <nav aria-label="{{ __('curriculum.browser.framework') }}" class="mt-6 flex flex-wrap gap-2">
            @foreach ($frameworks as $f)
                <button type="button" wire:click="$set('selected', '{{ $f->public_id }}')" @if ($framework->id === $f->id) aria-current="true" @endif
                    @class(['min-h-11 rounded-full px-4 font-bold', 'bg-brand-700 text-white' => $framework->id === $f->id, 'bg-white ring-1 ring-ink/15 hover:bg-brand-50' => $framework->id !== $f->id])>
                    {{ $f->name }} · {{ $f->version }}
                </button>
            @endforeach
        </nav>

        <div class="mt-6 flex flex-wrap items-center gap-2">
            <x-badge :tone="$framework->precedence === 'primary' ? 'brand' : 'learn'">{{ __('curriculum.browser.'.$framework->precedence) }}</x-badge>
            <x-badge :tone="$framework->status === 'active' ? 'brand' : 'sun'">{{ __('curriculum.browser.status.'.$framework->status) }}</x-badge>
            <span class="text-sm text-ink-muted">{{ $framework->issuer }}</span>
        </div>

        @php
            $areas = $tree['areas']; $competencies = $tree['competencies']->groupBy('learning_area_id'); $skills = $tree['skills']->groupBy('competency_id');
            $outcomes = $tree['outcomes']->groupBy('learning_area_id'); $grades = $tree['grades'];
            $orphans = $tree['competencies']->whereNull('learning_area_id');
        @endphp

        <div class="mt-8 space-y-6">
            @forelse ($areas as $area)
                @php $a = $area->label($locale); @endphp
                <section class="surface p-6" aria-labelledby="area-{{ $area->id }}">
                    <h2 id="area-{{ $area->id }}" class="text-xl">{{ $a['text'] }}
                        @unless ($a['reviewed'])<span class="ml-2 align-middle text-xs font-bold text-coral-700">({{ __('curriculum.browser.unreviewed') }})</span>@endunless</h2>
                    <p class="text-sm text-ink-muted">{{ $area->domain }}@if ($area->official_code) · {{ __('curriculum.browser.official_code') }}: {{ $area->official_code }}@endif</p>

                    @foreach ($competencies->get($area->id, collect()) as $competency)
                        @php $c = $competency->label($locale); @endphp
                        <div class="mt-4 border-l-4 border-brand-300 pl-4">
                            <h3 class="font-extrabold">{{ $c['text'] }}@unless ($c['reviewed'])<span class="ml-2 text-xs font-bold text-coral-700">({{ __('curriculum.browser.unreviewed') }})</span>@endunless</h3>
                            <ul class="mt-1 list-disc space-y-0.5 pl-5">
                                @foreach ($skills->get($competency->id, collect()) as $skill)
                                    @php $s = $skill->label($locale); @endphp
                                    <li>{{ $s['text'] }}@unless ($s['reviewed'])<span class="ml-2 text-xs font-bold text-coral-700">({{ __('curriculum.browser.unreviewed') }})</span>@endunless</li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach

                    @if ($outcomes->get($area->id, collect())->isNotEmpty())
                        <h3 class="mt-5 font-extrabold">{{ __('curriculum.browser.outcomes') }}</h3>
                        <ul class="mt-1 space-y-1">
                            @foreach ($outcomes->get($area->id) as $outcome)
                                @php $o = $outcome->label($locale); @endphp
                                <li><span class="text-sm font-bold text-ink-muted">{{ $grades[$outcome->grade_level_id] ?? '' }}</span> {{ $o['text'] }}@unless ($o['reviewed'])<span class="ml-2 text-xs font-bold text-coral-700">({{ __('curriculum.browser.unreviewed') }})</span>@endunless</li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @empty
                <p class="rounded-card bg-white p-6 text-ink-muted ring-1 ring-ink/5">{{ __('curriculum.browser.no_areas') }}</p>
            @endforelse
        </div>
    @endif
</div>
