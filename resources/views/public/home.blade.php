<x-layouts.public :title="__('home.meta.title')" :description="__('home.meta.description')">

    {{-- Hero: bold headline, the first-steps journey, and the little Kanyana game --}}
    <section aria-labelledby="hero-heading" class="hero-home relative overflow-hidden" data-parallax>
        {{-- Soft colour glows and floating toy blocks (decorative; the blocks drift with the pointer on large screens) --}}
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <x-art.cube letter="A" tone="sun" class="parallax d2 absolute left-[1%] top-[60%] hidden w-14 motion-safe:animate-float-slow xl:block" />
            <x-art.cube letter="B" tone="brand" class="parallax d3 absolute right-[2%] top-[10%] hidden w-16 motion-safe:animate-float md:block" />
            <x-art.cube letter="1" tone="grow" class="parallax d1 absolute left-[44%] top-[6%] hidden w-12 motion-safe:animate-float-slow lg:block" />
        </div>

        <x-container class="relative grid grid-cols-[minmax(0,1fr)] items-center gap-12 pb-24 pt-10 sm:pt-16 lg:grid-cols-[1.02fr_1fr] lg:gap-10">
            <div class="hero-in min-w-0">
                <x-badge tone="brand" class="self-start shadow-soft">{{ __('home.hero.eyebrow') }}</x-badge>
                <h1 id="hero-heading" @class(['hero-title mt-5 font-black leading-[1.04] tracking-tight', 'text-[2.7rem] sm:text-6xl lg:text-7xl' => app()->getLocale() !== 'rw', 'text-[2.3rem] sm:text-5xl lg:text-6xl' => app()->getLocale() === 'rw'])>{{ __('home.hero.title') }}</h1>
                <svg aria-hidden="true" viewBox="0 0 220 14" class="mt-3 h-3.5 w-40 sm:w-52" fill="none"><path d="M3 9 C 30 1, 55 14, 85 6 S 140 2, 170 8 S 205 6, 217 4" stroke="#F59E0B" stroke-width="5" stroke-linecap="round" /></svg>
                <p class="mt-6 max-w-xl text-lg text-ink-muted sm:text-xl">{{ __('home.hero.lead') }}</p>

                {{-- The journey: first letter, first sound, first word --}}
                <div class="journey mt-8 max-w-xl">
                    <p class="text-sm font-extrabold uppercase tracking-widest text-brand-800">{{ __('home.hero.path_label') }}</p>
                    <ol class="relative mt-4 grid grid-cols-3 gap-2">
                        <svg aria-hidden="true" viewBox="0 0 300 50" preserveAspectRatio="none" class="absolute inset-x-[14%] top-2 h-12 w-[72%]" fill="none">
                            <path d="M0 26 C 40 2, 80 50, 150 26 S 260 2, 300 26" stroke="#CBD5E1" stroke-width="4" stroke-linecap="round" stroke-dasharray="2 11" />
                            <path d="M0 26 C 40 2, 80 50, 150 26" class="journey-draw" stroke="#16A34A" stroke-width="4" stroke-linecap="round" stroke-dasharray="2 11" />
                        </svg>
                        @foreach (__('home.hero.path') as $i => $label)
                            <li class="relative flex flex-col items-center gap-2 text-center">
                                <span @class(['journey-node', 'node-blue' => $i === 0, 'node-yellow' => $i === 1, 'node-green' => $i === 2])>
                                    @if ($i === 0)<span class="text-3xl font-black sm:text-4xl">A</span>
                                    @elseif ($i === 1)<x-icon name="volume-2" class="size-8 sm:size-9" />
                                    @else<span class="text-xl font-black tracking-wide sm:text-2xl">ABA</span>@endif
                                    <span class="journey-num">{{ $i + 1 }}</span>
                                </span>
                                <span class="text-sm font-extrabold leading-tight sm:text-base">{{ $label }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>
                <div class="mt-8 flex flex-wrap gap-3">
                    <x-button href="#how" class="press !px-8 shadow-lift">{{ __('home.hero.cta_primary') }}</x-button>
                    <x-button href="#join" variant="secondary" class="press !px-8">{{ __('home.hero.cta_secondary') }}</x-button>
                </div>
            </div>

            {{-- Right side of the banner: the little game. Without JavaScript the illustrated scene is shown instead. --}}
            <div class="relative mx-auto w-full min-w-0 max-w-lg">
                <div class="game-nojs">
                    <div role="img" aria-label="{{ __('home.hero.art_label') }}" class="hero-scene relative mx-auto aspect-square w-full max-w-md lg:max-w-lg">
                        <div aria-hidden="true" class="absolute inset-4 rounded-full bg-brand-100"></div>
                        <div aria-hidden="true" class="absolute inset-12 rounded-full bg-sun-100"></div>
                        <x-art.sun class="absolute right-2 top-0 w-24 motion-safe:animate-float-slow" />
                        <x-art.cloud class="absolute left-0 top-12 w-28 opacity-95 motion-safe:animate-float-slow" />
                        <x-art.star class="absolute left-[14%] top-[34%] w-10 motion-safe:animate-wiggle" />
                        <x-art.friend pose="hold" class="absolute bottom-3 left-[2%] w-[36%] drop-shadow-sm motion-safe:animate-float-slow" />
                        <x-art.kanyana pose="wave" class="absolute bottom-3 left-[34%] w-[40%] drop-shadow-sm motion-safe:animate-float" />
                        <x-art.blocks class="absolute bottom-3 right-0 w-[30%]" />
                    </div>
                </div>
                @include('public.home.play')
            </div>
        </x-container>

        {{-- A soft wave into the next section --}}
        <svg aria-hidden="true" viewBox="0 0 1440 80" preserveAspectRatio="none" class="absolute inset-x-0 bottom-[-1px] h-12 w-full sm:h-16" fill="none"><path d="M0 44 C 240 0 480 84 720 44 S 1200 4 1440 44 V80 H0 Z" fill="#fff" /></svg>
    </section>

    {{-- The meaning behind the name --}}
    <section id="meaning" aria-labelledby="meaning-heading" class="relative scroll-mt-24 overflow-hidden bg-white py-16 sm:py-24">
        <x-container class="grid items-center gap-12 lg:grid-cols-2">
            <div class="reveal-left relative mx-auto w-full max-w-md" aria-hidden="true">
                <div class="aspect-[5/4] rounded-blob bg-gradient-to-br from-brand-100 via-sun-100 to-bloom-100 p-6">
                    <div class="relative size-full">
                        <svg viewBox="0 0 300 240" fill="none" class="absolute inset-0 size-full">
                            <path d="M10 200 Q90 120 150 170 T290 60" stroke="#16A34A" stroke-width="5" stroke-linecap="round" stroke-dasharray="2 16"/>
                        </svg>
                        <x-art.footsteps class="absolute bottom-2 left-2 w-20 text-grow-500/70 motion-safe:animate-wiggle" />
                        <x-art.footsteps class="absolute bottom-[34%] left-[30%] w-16 -rotate-12 text-grow-500/50" />
                        <x-art.friend pose="walk" class="absolute bottom-0 right-[36%] w-[32%] motion-safe:animate-float-slow" />
                        <x-art.kanyana pose="walk" class="absolute bottom-0 right-[4%] w-[36%] motion-safe:animate-float" />
                        <x-art.blocks class="absolute left-2 top-2 w-[34%] motion-safe:-rotate-3" />
                        <x-art.star class="absolute right-[12%] top-3 w-9 motion-safe:animate-wiggle" />
                    </div>
                </div>
            </div>

            <div>
                <p class="mb-3 text-sm font-extrabold uppercase tracking-widest text-brand-800">{{ __('home.meaning.eyebrow') }}</p>
                <h2 id="meaning-heading" class="text-5xl font-black text-brand-700 sm:text-6xl lg:text-7xl">{{ __('home.meaning.title') }}</h2>
                <div class="stagger mt-8 grid gap-4">
                    @foreach ([1 => ['bg-sun-100', 'bg-sun-500'], 2 => ['bg-grow-50', 'bg-grow-500'], 3 => ['bg-bloom-50', 'bg-bloom-300']] as $n => [$bg, $dot])
                        <div class="flex gap-4 rounded-card {{ $bg }} p-5">
                            <span aria-hidden="true" class="mt-1.5 size-4 shrink-0 rounded-full {{ $dot }}"></span>
                            <p @class(['text-lg', 'font-extrabold text-brand-900' => $n === 3])>{{ __('home.meaning.body_'.$n) }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </x-container>
    </section>

    {{-- Kanyana's story: clearly labelled as fictional --}}
    <x-section id="story" tone="soft" :eyebrow="__('home.story.eyebrow')" :title="__('home.story.title')">
        <div class="mb-12 flex flex-wrap items-start gap-3 rounded-card bg-white p-4 ring-1 ring-ink/10">
            <x-badge tone="sun">{{ __('home.story.label') }}</x-badge>
            <p class="flex-1 basis-64 text-ink-muted">{{ __('home.story.disclaimer') }}</p>
        </div>

        <ol class="relative grid gap-12 border-l-4 border-dashed border-grow-300 pl-8 lg:grid-cols-5 lg:gap-4 lg:border-l-0 lg:pl-0">
            @foreach (__('home.story.steps') as $i => $step)
                @php $accent = ['coral', 'sun', 'brand', 'learn', 'brand'][$i]; @endphp
                <li class="story-step relative flex flex-col">
                    {{-- Progress track (horizontal on desktop) --}}
                    <div aria-hidden="true" class="mb-4 hidden items-center lg:flex">
                        <span class="story-dot grid size-9 shrink-0 place-items-center rounded-full bg-grow-700 text-sm font-black text-white">{{ $i + 1 }}</span>
                        @unless ($loop->last)
                            <span class="ml-1 h-1.5 flex-1 overflow-hidden rounded-full bg-ink/10"><span class="story-fill block h-full rounded-full bg-grow-500"></span></span>
                        @endunless
                    </div>
                    <span aria-hidden="true" class="story-dot absolute -left-[3.2rem] top-0 grid size-9 place-items-center rounded-full bg-grow-700 text-sm font-black text-white ring-4 ring-brand-50 lg:hidden">{{ $i + 1 }}</span>

                    <div class="lift flex-1 overflow-hidden rounded-card bg-white shadow-soft ring-1 ring-ink/5">
                        <x-art.story :n="$i + 1" class="story-art w-full" />
                        <div class="p-4">
                            <p class="text-xs font-extrabold uppercase tracking-widest text-brand-800">{{ __('home.story.step', ['number' => $i + 1, 'total' => 5]) }}</p>
                            <h3 class="mt-1 text-lg">{{ $step['title'] }}</h3>
                            <p class="mt-2 text-sm text-ink-muted">{{ $step['text'] }}</p>
                        </div>
                    </div>
                </li>
            @endforeach
        </ol>

        <p class="mt-12 max-w-3xl text-xl font-extrabold text-brand-900 sm:text-2xl">{{ __('home.story.closing') }}</p>
    </x-section>

    {{-- How AkabaGO works --}}
    <x-section id="how" :eyebrow="__('home.journey.eyebrow')" :title="__('home.journey.title')" :intro="__('home.journey.intro')">
        <livewire:public.learning-journey />
    </x-section>

    {{-- Three learning partners --}}
    <x-section id="partners" tone="cream" :eyebrow="__('home.partners.eyebrow')" :title="__('home.partners.title')">
        @php
            $skins = [
                'children' => ['card' => 'bg-sun-100 rounded-blob ring-4 ring-sun-300 motion-safe:-rotate-1', 'title' => 'text-3xl font-black', 'dot' => 'bg-sun-600'],
                'parents' => ['card' => 'bg-bloom-50 rounded-[2rem] ring-2 ring-bloom-200', 'title' => 'text-2xl', 'dot' => 'bg-bloom-700'],
                'teachers' => ['card' => 'bg-white rounded-card ring-1 ring-brand-200 border-t-8 border-t-brand-600', 'title' => 'text-xl uppercase tracking-wide text-brand-800', 'dot' => 'bg-brand-600'],
            ];
        @endphp
        <div class="grid gap-6 lg:grid-cols-3">
            @foreach ($skins as $key => $skin)
                <div class="{{ ['reveal-zoom', 'reveal', 'reveal-right'][$loop->index] }} lift h-full overflow-hidden p-5 shadow-soft {{ $skin['card'] }}">
                    <x-art.scene :type="$key" class="w-full" />
                    <h3 class="mt-5 {{ $skin['title'] }}">{{ __("home.partners.$key.title") }}</h3>
                    <ul class="mt-4 space-y-3">
                        @foreach (__("home.partners.$key.items") as $item)
                            <li class="flex gap-3">
                                <span aria-hidden="true" class="mt-2.5 size-2.5 shrink-0 rounded-full {{ $skin['dot'] }}"></span>
                                <span>{{ $item }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </x-section>

    {{-- Printable Learning Kit (planned) --}}
    <x-section id="kit" :eyebrow="__('home.kit.eyebrow')" :title="__('home.kit.title')" :intro="__('home.kit.intro')">
        <p class="mb-8 flex flex-wrap items-center gap-3">
            <x-badge tone="sun">{{ __('home.kit.planned') }}</x-badge>
            <span class="text-sm text-ink-muted">{{ __('home.kit.card_note') }}</span>
        </p>

        <ul class="stagger grid gap-6 sm:grid-cols-2 lg:grid-cols-5">
            @foreach (__('home.kit.categories') as $i => $category)
                <li class="lift rounded-card bg-cream p-4 ring-1 ring-ink/5 {{ ['motion-safe:lg:-rotate-2', 'motion-safe:lg:rotate-1', 'motion-safe:lg:-rotate-1', 'motion-safe:lg:rotate-2', 'motion-safe:lg:-rotate-1'][$i] }}">
                    <x-art.kit-card :n="$i + 1" class="mx-auto w-3/4" />
                    <h3 class="mt-3 text-lg">{{ $category['name'] }}</h3>
                    <p class="mt-1 text-sm text-ink-muted">{{ $category['text'] }}</p>
                </li>
            @endforeach
        </ul>

        {{-- Scan, Learn and Play --}}
        <div class="relative mt-14 overflow-hidden rounded-blob bg-learn-100 p-6 sm:p-10">
            <x-art.star class="pointer-events-none absolute right-8 top-6 w-10 motion-safe:animate-wiggle" />
            <div class="flex flex-wrap items-center gap-3">
                <h3 class="text-2xl sm:text-3xl">{{ __('home.kit.qr_title') }}</h3>
                <x-badge tone="sun">{{ __('home.kit.feature_planned') }}</x-badge>
            </div>
            <p class="mt-3 max-w-3xl text-lg">{{ __('home.kit.qr_text') }}</p>

            <ol aria-label="{{ __('home.kit.flow_label') }}" class="stagger mt-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-4 lg:gap-4">
                @foreach (__('home.kit.flow') as $i => $label)
                    <li class="relative flex flex-col items-center text-center">
                        <div class="flex h-52 items-center justify-center">
                            @switch($i)
                                @case(0)
                                    <div class="relative">
                                        <x-art.kit-card :n="1" class="w-32 motion-safe:-rotate-3" />
                                        <x-art.qr class="absolute -bottom-3 -right-6 w-16 rounded-lg shadow-soft" />
                                    </div>
                                    @break
                                @case(1)
                                    <div class="relative">
                                        <x-art.qr class="w-28 rounded-xl shadow-soft" />
                                        <span aria-hidden="true" class="scan-line absolute inset-x-0 top-3 h-1.5 rounded-full bg-coral-500 shadow-lift"></span>
                                        <x-art.phone-qr class="absolute -bottom-8 -right-8 w-16 motion-safe:rotate-12" />
                                    </div>
                                    @break
                                @case(2)
                                    <x-art.phone-qr class="w-28 motion-safe:animate-float" />
                                    @break
                                @default
                                    <div class="relative">
                                        <div class="flex items-end -space-x-5">
                                            <x-art.friend pose="celebrate" class="w-24" />
                                            <x-art.kanyana pose="celebrate" class="w-24" />
                                        </div>
                                        <x-art.star class="absolute -left-4 top-0 w-9 motion-safe:animate-wiggle" />
                                        <x-art.star class="absolute -right-3 top-8 w-6 motion-safe:animate-wiggle" />
                                    </div>
                            @endswitch
                        </div>
                        <span aria-hidden="true" class="mt-3 grid size-8 place-items-center rounded-full bg-ink text-sm font-black text-white">{{ $i + 1 }}</span>
                        <p class="mt-2 text-lg font-extrabold">{{ $label }}</p>
                        @unless ($loop->last)
                            <svg aria-hidden="true" viewBox="0 0 24 24" class="absolute -right-4 top-24 hidden size-8 text-brand-700 lg:block"><path d="M4 12h14m-5-6 6 6-6 6" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        @endunless
                    </li>
                @endforeach
            </ol>
        </div>
    </x-section>

    {{-- Why AkabaGO --}}
    <x-section id="why" tone="soft" :eyebrow="__('home.why.eyebrow')" :title="__('home.why.title')">
        @php
            $icons = ['personal', 'screen', 'parents', 'teacher', 'internet', 'access'];
            $tints = ['bg-brand-100', 'bg-magic-100', 'bg-bloom-100', 'bg-learn-100', 'bg-sun-100', 'bg-grow-100'];
        @endphp
        <ul class="stagger grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach (__('home.why.items') as $i => $item)
                <li class="lift rounded-card bg-white p-6 shadow-soft ring-1 ring-ink/5">
                    <span class="pop-in grid size-16 place-items-center rounded-2xl {{ $tints[$i] }}"><x-art.icon :name="$icons[$i]" class="size-10" /></span>
                    <h3 class="mt-4 text-xl">{{ $item['title'] }}</h3>
                    <p class="mt-2 text-ink-muted">{{ $item['text'] }}</p>
                    @if ($icons[$i] === 'internet')
                        <p class="mt-3"><x-badge tone="sun">{{ __('home.kit.feature_planned') }}</x-badge></p>
                    @endif
                </li>
            @endforeach
        </ul>
    </x-section>

    {{-- Impact vision: intended outcomes only, no invented statistics --}}
    <x-section id="impact" :eyebrow="__('home.impact.eyebrow')" :title="__('home.impact.title')" :intro="__('home.impact.intro')">
        @php $outcomeIcons = ['literacy', 'parents', 'teacher', 'access']; @endphp
        <ul class="stagger grid gap-5 sm:grid-cols-2">
            @foreach (__('home.impact.items') as $i => $item)
                <li class="flex gap-4 rounded-card bg-cream p-5 ring-1 ring-ink/5">
                    <span class="pop-in grid size-16 shrink-0 place-items-center rounded-2xl bg-white shadow-soft"><x-art.icon :name="$outcomeIcons[$i]" class="size-10" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="text-lg font-bold">{{ $item }}</p>
                        {{-- Empty, dashed track: nothing has been measured, so nothing is filled in. --}}
                        <div aria-hidden="true" class="mt-3 h-3 rounded-full border-2 border-dashed border-ink/25"></div>
                        <p class="mt-2 flex flex-wrap gap-2"><x-badge tone="brand">{{ __('home.impact.badge') }}</x-badge><x-badge tone="ink">{{ __('home.impact.unmeasured') }}</x-badge></p>
                    </div>
                </li>
            @endforeach
        </ul>
        <p class="mt-8 max-w-3xl rounded-card bg-brand-50 p-5 font-bold text-brand-900">{{ __('home.impact.note') }}</p>
    </x-section>

    {{-- Join the movement --}}
    <x-section id="join" tone="deep" :eyebrow="__('home.join.eyebrow')" :title="__('home.join.title')" :intro="__('home.join.intro')" class="relative overflow-hidden">
        <x-art.friend pose="celebrate" aria-hidden="true" class="pointer-events-none absolute -right-4 bottom-0 hidden w-44 opacity-95 lg:block motion-safe:animate-float" />
        @php $groupIcons = ['school', 'ngo', 'sponsor', 'creator']; @endphp
        <ul class="stagger grid gap-4 sm:grid-cols-2 lg:grid-cols-4 lg:pr-36">
            @foreach (__('home.join.groups') as $i => $group)
                <li class="lift flex items-center gap-4 rounded-card bg-white/10 p-5 text-lg font-bold ring-1 ring-white/15">
                    <span class="pop-in grid size-14 shrink-0 place-items-center rounded-2xl bg-white"><x-art.icon :name="$groupIcons[$i]" class="size-9" /></span>
                    <span>{{ $group }}</span>
                </li>
            @endforeach
        </ul>
        <p class="mt-8 flex flex-wrap items-center gap-3 text-brand-100"><x-badge tone="sun">{{ __('home.kit.feature_planned') }}</x-badge> {{ __('home.join.soon') }}</p>
    </x-section>

    {{-- Closing message --}}
    <section aria-labelledby="final-heading" class="relative overflow-hidden bg-sun-500 py-16 text-center text-ink">
        <x-art.footsteps aria-hidden="true" class="pointer-events-none absolute left-6 top-6 w-24 -rotate-12 text-ink/10" />
        <x-art.footsteps aria-hidden="true" class="pointer-events-none absolute bottom-4 right-8 w-28 rotate-12 text-ink/10" />
        <x-container class="relative">
            <h2 id="final-heading" class="reveal-zoom text-3xl sm:text-5xl">{{ __('home.final.title') }}</h2>
            <p class="reveal mx-auto mt-3 max-w-2xl text-lg font-bold">{{ __('home.final.text') }}</p>
        </x-container>
    </section>
</x-layouts.public>
