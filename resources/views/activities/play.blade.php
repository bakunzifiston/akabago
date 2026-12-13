<x-layouts.learner :title="$title">
    <div class="mx-auto max-w-3xl">
        <p class="mt-2"><a href="{{ route('learn.home') }}" class="inline-flex min-h-12 items-center rounded-full bg-white px-5 text-lg font-bold shadow-soft ring-1 ring-ink/10">← {{ __('activities.player.back') }}</a></p>
        <h1 class="mt-4 text-center text-3xl font-black">{{ $title }}</h1>
        @if ($instructions)<p class="mt-2 text-center text-xl text-ink-muted">{{ $instructions }}</p>@endif

        <div id="player" class="mt-8" lang="{{ app()->getLocale() }}" data-config='@json($config, JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)'>
            <noscript><p class="rounded-3xl bg-white p-6 text-xl">{{ __('activities.player.needs_js') }}</p></noscript>
        </div>
    </div>
    @vite('resources/js/activity-player.js')
</x-layouts.learner>
