@php
    $stepsText = __('home.journey.steps');
    $current = $stepsText[$step - 1];
    $tones = ['brand', 'sun', 'coral', 'learn', 'brand'];
@endphp

<div class="grid gap-8 lg:grid-cols-[minmax(0,20rem)_1fr]">
    {{-- Plain links first: they work without JavaScript. Livewire upgrades them to in-place updates. --}}
    <nav aria-label="{{ __('home.journey.nav_label') }}">
        <ol class="grid gap-2">
            @foreach ($steps as $n)
                <li>
                    <a href="{{ route('home', ['locale' => $locale, 'step' => $n]) }}#how"
                       wire:click.prevent="select({{ $n }})"
                       @if ($n === $step) aria-current="step" @endif
                       @class([
                           'flex min-h-14 items-center gap-3 rounded-card px-4 py-2 font-extrabold ring-1 ring-inset motion-safe:transition-colors',
                           'bg-brand-700 text-white ring-brand-700' => $n === $step,
                           'bg-white text-ink ring-ink/15 hover:bg-brand-50' => $n !== $step,
                       ])>
                        <span aria-hidden="true" @class([
                            'grid size-8 shrink-0 place-items-center rounded-full text-sm font-black',
                            'bg-white text-brand-900' => $n === $step,
                            'bg-ink text-white' => $n !== $step,
                        ])>{{ $n }}</span>
                        {{ $stepsText[$n - 1]['name'] }}
                    </a>
                </li>
            @endforeach
        </ol>
    </nav>

    <div aria-live="polite" class="rounded-card bg-cream p-6 sm:p-10">
        <div class="flex items-center gap-5">
            <x-letter-tile :tone="$tones[$step - 1]" class="size-20 shrink-0 text-4xl sm:size-24">{{ $step }}</x-letter-tile>
            <div>
                <p class="text-sm font-extrabold uppercase tracking-widest text-brand-800">
                    {{ __('home.journey.stage', ['number' => $step, 'total' => count($steps)]) }}
                </p>
                <h3 class="text-3xl sm:text-4xl">{{ $current['name'] }}</h3>
            </div>
        </div>
        <p class="mt-6 max-w-2xl text-xl">{{ $current['text'] }}</p>
    </div>
</div>
