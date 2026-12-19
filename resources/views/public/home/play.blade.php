{{-- A short demo game for children visiting the site. It saves nothing, sends nothing and is not the curriculum.
     The rounds are built here (so they are translated like the rest of the page) and played by resources/js/demo-game.js. --}}
@php
    $g = 'home.game.';
    $rounds = [
        ['q' => __($g.'r1.q'), 'visual' => ['type' => 'blocks', 'n' => 3], 'kind' => 'text', 'options' => [['label' => '2', 'ok' => false], ['label' => '3', 'ok' => true], ['label' => '4', 'ok' => false]]],
        ['q' => __($g.'r2.q'), 'visual' => null, 'kind' => 'color', 'options' => [
            ['label' => __($g.'colors.blue'), 'tone' => 'blue', 'ok' => false], ['label' => __($g.'colors.yellow'), 'tone' => 'yellow', 'ok' => true], ['label' => __($g.'colors.green'), 'tone' => 'green', 'ok' => false]]],
        ['q' => __($g.'r3.q'), 'visual' => null, 'kind' => 'text', 'options' => [['label' => 'K', 'ok' => false], ['label' => 'M', 'ok' => false], ['label' => 'A', 'ok' => true]]],
        ['q' => __($g.'r4.q'), 'visual' => ['type' => 'shapes', 'seq' => ['circle', 'square', 'circle', 'square', '?']], 'kind' => 'shape', 'options' => [
            ['label' => __($g.'shapes.square'), 'shape' => 'square', 'ok' => false], ['label' => __($g.'shapes.triangle'), 'shape' => 'triangle', 'ok' => false], ['label' => __($g.'shapes.circle'), 'shape' => 'circle', 'ok' => true]]],
        ['q' => __($g.'r5.q'), 'visual' => null, 'kind' => 'stars', 'options' => [
            ['label' => __($g.'stars', ['n' => 2]), 'n' => 2, 'ok' => false], ['label' => __($g.'stars', ['n' => 5]), 'n' => 5, 'ok' => true]]],
    ];
    // Real recorded sounds, if the site owner has added them: public/sounds/correct|step|level|retry .wav/.mp3/.ogg (made by scripts/make-game-sounds.py).
    $sounds = [];
    foreach (['correct', 'step', 'level', 'retry'] as $kind) {
        foreach (['wav', 'mp3', 'ogg'] as $ext) {
            if (is_file(public_path("sounds/{$kind}.{$ext}"))) {
                $sounds[$kind] = "/sounds/{$kind}.{$ext}";
                break;
            }
        }
    }
    $text = ['sound_on' => __($g.'sound_on'), 'sound_off' => __($g.'sound_off'), 'step' => __($g.'step'), 'correct' => __($g.'correct'), 'wrong' => __($g.'wrong'), 'next' => __($g.'next')];
@endphp
<section id="play" aria-labelledby="play-heading" class="relative scroll-mt-24">
    {{-- Hidden until the game script has started, so nobody sees half a game without JavaScript --}}
    <div data-game-wrap hidden>
        {{-- Kanyana and two friends stand on top of the game card --}}
        <div aria-hidden="true" class="hero-stage relative z-20 -mb-6 flex min-w-0 items-end justify-center gap-0.5 px-2 sm:gap-1 sm:px-4">
            <x-art.cube letter="A" tone="sun" class="parallax d2 mb-2 w-9 shrink-0 motion-safe:animate-float-slow sm:w-14" />
            <x-art.friend pose="wave" shirt="#16A34A" class="parallax d1 -mr-2 h-24 w-auto shrink drop-shadow-lg sm:-mr-3 sm:h-36" />
            <x-art.kanyana pose="wave" class="parallax d3 relative z-10 h-32 w-auto shrink drop-shadow-xl motion-safe:animate-float sm:h-44" />
            <x-art.friend pose="hold" class="parallax d1 -ml-2 h-24 w-auto shrink drop-shadow-lg sm:-ml-3 sm:h-36" />
            <x-art.cube letter="B" tone="brand" class="parallax d2 mb-2 w-9 shrink-0 motion-safe:animate-float sm:w-14" />
        </div>

        <div class="game-card relative z-10" data-demo-game data-rounds="{{ json_encode($rounds, JSON_UNESCAPED_UNICODE) }}" data-text="{{ json_encode($text, JSON_UNESCAPED_UNICODE) }}" data-sounds="{{ json_encode($sounds, JSON_UNESCAPED_SLASHES) }}">
            <header class="game-head">
                <x-badge tone="sun" class="shadow-soft">{{ __($g.'eyebrow') }}</x-badge>
                <h2 id="play-heading" class="mt-2 text-xl font-black text-white sm:text-2xl">{{ __($g.'title') }}</h2>
                <p class="mt-1 text-sm text-white/90">{{ __($g.'intro') }}</p>
                <button type="button" class="game-sound" data-sound aria-pressed="true"><x-icon name="volume-2" class="size-4" /><span data-sound-label>{{ __($g.'sound_on') }}</span></button>
            </header>

            {{-- Cheers (claps and confetti) are drawn here; purely decorative --}}
            <div class="game-react" aria-hidden="true" data-react></div>

            <div class="p-4 sm:p-6">
                {{-- The path: a fill grows along it and Kanyana walks one step each time an answer is right --}}
                <div class="relative mb-6 pt-14" aria-hidden="true">
                    <div class="absolute inset-x-0 top-0 h-14">
                        <div class="game-walker" data-walker><x-art.kanyana pose="walk" class="h-14 w-auto drop-shadow-md" /></div>
                    </div>
                    <div class="game-track"><div class="game-track-fill track-0" data-track></div></div>
                    <ol class="relative flex items-center justify-between gap-1">
                        @for ($i = 1; $i <= count($rounds); $i++)
                            <li class="game-dot" data-dot>{{ $i }}</li>
                        @endfor
                        <li class="game-dot game-flag" data-dot><x-icon name="sparkles" class="size-5" /></li>
                    </ol>
                </div>

                <div data-stage>
                    <p class="text-sm font-extrabold uppercase tracking-widest text-sun-700" data-step></p>
                    <h3 class="mt-1 text-xl font-black sm:text-2xl" tabindex="-1" data-question></h3>
                    <div class="mt-4 flex min-h-16 flex-wrap items-center gap-3" data-visual></div>
                    <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3" data-options></div>
                    <p class="mt-4 min-h-7 text-lg font-extrabold" role="status" aria-live="polite" data-feedback></p>
                </div>

                <div class="hidden text-center" data-done>
                    <div class="finale-stars" aria-hidden="true"><span>★</span><span>★</span><span>★</span></div>
                    <x-art.kanyana pose="celebrate" class="mx-auto h-32 w-auto motion-safe:animate-pop" />
                    <h3 class="mt-3 text-xl font-black sm:text-2xl" tabindex="-1">{{ __($g.'done_title') }}</h3>
                    <p class="mx-auto mt-3 max-w-xl text-ink-muted">{{ __($g.'done_text') }}</p>
                    <div class="mt-5 flex flex-wrap justify-center gap-3">
                        <x-button type="button" data-restart class="press">{{ __($g.'again') }}</x-button>
                        <x-button href="#how" variant="secondary" class="press">{{ __($g.'learn_more') }}</x-button>
                    </div>
                </div>

                <p class="mt-6 border-t border-line pt-4 text-center text-sm text-ink-muted">{{ __($g.'note') }}</p>
            </div>
        </div>
    </div>
</section>
