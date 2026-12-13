<x-layouts.public :title="__('home.meta.title')" :description="__('home.meta.description')">

    {{-- Hero --}}
    <section aria-labelledby="hero-heading" class="relative overflow-hidden bg-cream">
        <x-container class="grid items-center gap-12 py-16 sm:py-24 lg:grid-cols-2">
            <div>
                <x-badge tone="brand">{{ __('home.hero.eyebrow') }}</x-badge>
                <h1 id="hero-heading" class="mt-5 text-4xl sm:text-5xl lg:text-6xl">{{ __('home.hero.title') }}</h1>
                <p class="mt-6 max-w-xl text-lg text-ink-muted sm:text-xl">{{ __('home.hero.lead') }}</p>
                <p class="mt-4 max-w-xl text-lg font-bold text-brand-900">{{ __('home.hero.support') }}</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <x-button href="#how">{{ __('home.hero.cta_primary') }}</x-button>
                    <x-button href="#join" variant="secondary">{{ __('home.hero.cta_secondary') }}</x-button>
                </div>
            </div>

            <div role="img" aria-label="{{ __('home.hero.art_label') }}" class="mx-auto grid w-full max-w-sm grid-cols-3 gap-3 sm:gap-4">
                <x-letter-tile tone="brand" class="motion-safe:-rotate-3">A</x-letter-tile>
                <x-letter-tile tone="sun" class="motion-safe:rotate-2">ka</x-letter-tile>
                <x-letter-tile tone="coral" class="motion-safe:-rotate-2">1</x-letter-tile>
                <x-letter-tile tone="learn" class="motion-safe:rotate-3">ba</x-letter-tile>
                <x-letter-tile tone="brand" class="motion-safe:-rotate-1">GO</x-letter-tile>
                <x-letter-tile tone="sun" class="motion-safe:rotate-2">2</x-letter-tile>
            </div>
        </x-container>
    </section>

    {{-- The meaning behind the name --}}
    <x-section id="meaning" :eyebrow="__('home.meaning.eyebrow')" :title="__('home.meaning.title')">
        <div class="grid gap-8 lg:grid-cols-3">
            <p class="text-lg">{{ __('home.meaning.body_1') }}</p>
            <p class="text-lg">{{ __('home.meaning.body_2') }}</p>
            <p class="text-lg">{{ __('home.meaning.body_3') }}</p>
        </div>
    </x-section>

    {{-- Kanyana's story: clearly labelled as fictional --}}
    <x-section id="story" tone="soft" :eyebrow="__('home.story.eyebrow')" :title="__('home.story.title')">
        <div class="mb-10 flex flex-wrap items-start gap-3 rounded-card bg-white p-4 ring-1 ring-ink/10">
            <x-badge tone="sun">{{ __('home.story.label') }}</x-badge>
            <p class="flex-1 basis-64 text-ink-muted">{{ __('home.story.disclaimer') }}</p>
        </div>

        <ol class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach (__('home.story.steps') as $i => $step)
                <li @class(['lg:col-span-1', 'md:col-span-2 lg:col-span-1' => $loop->last])>
                    <x-card :accent="['coral', 'sun', 'brand', 'learn', 'brand'][$i]" class="h-full">
                        <p class="flex items-center gap-3">
                            <span aria-hidden="true" class="grid size-9 shrink-0 place-items-center rounded-full bg-ink text-sm font-black text-white">{{ $i + 1 }}</span>
                            <span class="text-lg font-extrabold">{{ $step['title'] }}</span>
                        </p>
                        <p class="mt-3 text-ink-muted">{{ $step['text'] }}</p>
                    </x-card>
                </li>
            @endforeach
        </ol>

        <p class="mt-10 max-w-3xl text-xl font-extrabold text-brand-900">{{ __('home.story.closing') }}</p>
    </x-section>

    {{-- How AkabaGO works --}}
    <x-section id="how" :eyebrow="__('home.journey.eyebrow')" :title="__('home.journey.title')" :intro="__('home.journey.intro')">
        <livewire:public.learning-journey />
    </x-section>

    {{-- Three learning partners --}}
    <x-section id="partners" tone="cream" :eyebrow="__('home.partners.eyebrow')" :title="__('home.partners.title')">
        <div class="grid gap-5 lg:grid-cols-3">
            @foreach (['children' => 'sun', 'parents' => 'coral', 'teachers' => 'learn'] as $key => $accent)
                <x-card :accent="$accent" class="h-full">
                    <h3 class="text-xl">{{ __("home.partners.$key.title") }}</h3>
                    <ul class="mt-4 space-y-3">
                        @foreach (__("home.partners.$key.items") as $item)
                            <li class="flex gap-3">
                                <span aria-hidden="true" class="mt-2 size-2 shrink-0 rounded-full bg-brand-500"></span>
                                <span>{{ $item }}</span>
                            </li>
                        @endforeach
                    </ul>
                </x-card>
            @endforeach
        </div>
    </x-section>

    {{-- Printable Learning Kit (planned) --}}
    <x-section id="kit" :eyebrow="__('home.kit.eyebrow')" :title="__('home.kit.title')" :intro="__('home.kit.intro')">
        <p class="mb-6"><x-badge tone="sun">{{ __('home.kit.planned') }}</x-badge></p>

        <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            @foreach (__('home.kit.categories') as $i => $category)
                @php $tone = ['brand', 'sun', 'coral', 'learn', 'brand'][$i]; @endphp
                <li class="rounded-card bg-white p-5 ring-1 ring-ink/10 border-b-8 {{ ['brand' => 'border-b-brand-500', 'sun' => 'border-b-sun-500', 'coral' => 'border-b-coral-500', 'learn' => 'border-b-learn-500'][$tone] }}">
                    <h3 class="text-lg">{{ $category['name'] }}</h3>
                    <p class="mt-2 text-ink-muted">{{ $category['text'] }}</p>
                </li>
            @endforeach
        </ul>

        <div class="mt-10 rounded-card bg-learn-100 p-6 sm:p-8">
            <h3 class="text-xl">{{ __('home.kit.qr_title') }}</h3>
            <p class="mt-2 max-w-3xl">{{ __('home.kit.qr_text') }}</p>
        </div>
    </x-section>

    {{-- Why AkabaGO --}}
    <x-section id="why" tone="soft" :eyebrow="__('home.why.eyebrow')" :title="__('home.why.title')">
        <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach (__('home.why.items') as $item)
                <li class="rounded-card bg-white p-6 shadow-soft ring-1 ring-ink/5">
                    <h3 class="text-lg">{{ $item['title'] }}</h3>
                    <p class="mt-2 text-ink-muted">{{ $item['text'] }}</p>
                </li>
            @endforeach
        </ul>
    </x-section>

    {{-- Impact vision: intended outcomes only, no invented statistics --}}
    <x-section id="impact" :eyebrow="__('home.impact.eyebrow')" :title="__('home.impact.title')" :intro="__('home.impact.intro')">
        <ul class="grid gap-4 sm:grid-cols-2">
            @foreach (__('home.impact.items') as $item)
                <li class="flex gap-3 rounded-card bg-cream p-5">
                    <span aria-hidden="true" class="mt-1.5 size-3 shrink-0 rounded-full bg-sun-500"></span>
                    <span>{{ $item }}</span>
                </li>
            @endforeach
        </ul>
        <p class="mt-8 max-w-3xl rounded-card bg-brand-50 p-5 font-bold text-brand-900">{{ __('home.impact.note') }}</p>
    </x-section>

    {{-- Join the movement --}}
    <x-section id="join" tone="deep" :eyebrow="__('home.join.eyebrow')" :title="__('home.join.title')" :intro="__('home.join.intro')">
        <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach (__('home.join.groups') as $group)
                <li class="rounded-card bg-white/10 p-5 text-lg font-bold ring-1 ring-white/15">{{ $group }}</li>
            @endforeach
        </ul>
        <p class="mt-8 text-brand-100">{{ __('home.join.soon') }}</p>
    </x-section>

    {{-- Closing message --}}
    <section aria-labelledby="final-heading" class="bg-sun-500 py-14 text-center text-ink">
        <x-container>
            <h2 id="final-heading" class="text-3xl sm:text-4xl">{{ __('home.final.title') }}</h2>
            <p class="mx-auto mt-3 max-w-2xl text-lg font-bold">{{ __('home.final.text') }}</p>
        </x-container>
    </section>
</x-layouts.public>
