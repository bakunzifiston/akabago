@php
    $stepsText = __('home.journey.steps');
    $current = $stepsText[$step - 1];
    $tones = ['brand', 'sun', 'coral', 'learn', 'brand'];
    $nodeOn = ['brand' => 'bg-brand-600 text-white', 'sun' => 'bg-sun-500 text-ink', 'coral' => 'bg-coral-500 text-ink', 'learn' => 'bg-learn-700 text-white'];
    $fill = ['w-0', 'w-1/4', 'w-2/4', 'w-3/4', 'w-full'][$step - 1];
@endphp

<div>
    {{-- Learning path. Plain links first: they work without JavaScript; Livewire upgrades them. --}}
    <nav aria-label="{{ __('home.journey.nav_label') }}" class="relative">
        <div aria-hidden="true" class="absolute inset-x-[10%] top-7 hidden h-3 rounded-full bg-ink/10 lg:block">
            <div class="{{ $fill }} h-3 rounded-full bg-grow-500 motion-safe:transition-all motion-safe:duration-500"></div>
        </div>
        <ol class="relative grid grid-cols-5 gap-1 sm:gap-3">
            @foreach ($steps as $n)
                @php $done = $n < $step; $on = $n === $step; @endphp
                <li class="text-center">
                    <a href="{{ route('home', ['locale' => $locale, 'step' => $n]) }}#how"
                       wire:click.prevent="select({{ $n }})"
                       @if ($on) aria-current="step" @endif
                       class="press group flex flex-col items-center gap-2 rounded-card px-1 py-1 sm:px-2">
                        <span @class([
                            'relative grid size-14 place-items-center rounded-full text-xl font-black ring-4 ring-white shadow-soft motion-safe:transition-all',
                            $nodeOn[$tones[$n - 1]].' scale-110' => $on,
                            'bg-grow-600 text-white' => $done,
                            'bg-white text-ink ring-ink/10 group-hover:bg-brand-50' => ! $on && ! $done,
                        ])>
                            @if ($done)
                                <svg viewBox="0 0 24 24" aria-hidden="true" class="size-7"><path d="m5 12.5 4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            @else
                                {{ $n }}
                            @endif
                        </span>
                        <span @class(['text-xs font-extrabold leading-tight sm:text-base', 'text-brand-900' => $on, 'text-ink-muted' => ! $on])>{{ $stepsText[$n - 1]['name'] }}</span>
                    </a>
                </li>
            @endforeach
        </ol>
    </nav>

    <div aria-live="polite" class="mt-8">
        <div wire:key="stage-{{ $step }}" class="grid items-center gap-6 rounded-blob bg-cream p-5 shadow-soft ring-1 ring-ink/5 motion-safe:animate-swap sm:p-8 md:grid-cols-2">
            <div class="relative">
                <x-art.stage :n="$step" class="mx-auto w-full max-w-md" />
                @if ($step === 5)
                    <span aria-hidden="true" class="pointer-events-none absolute inset-0">
                        <x-art.star class="burst absolute -top-2 left-[8%] w-9" />
                        <x-art.star class="burst absolute right-[6%] top-[28%] w-7" />
                        <x-art.star class="burst absolute bottom-[10%] left-[14%] w-6" />
                    </span>
                @endif
            </div>
            <div>
                <p class="text-sm font-extrabold uppercase tracking-widest text-brand-800">
                    {{ __('home.journey.stage', ['number' => $step, 'total' => count($steps)]) }}
                </p>
                <h3 class="mt-1 text-4xl sm:text-5xl">{{ $current['name'] }}</h3>
                <p class="mt-4 text-xl">{{ $current['text'] }}</p>
            </div>
        </div>
    </div>
</div>
