@props([
    'id' => null,
    'tone' => 'plain',   // plain | cream | soft | deep
    'eyebrow' => null,
    'title' => null,
    'intro' => null,
    'center' => false,
])

@php
    $deep = $tone === 'deep';
    $tones = [
        'plain' => 'bg-white',
        'cream' => 'bg-cream',
        'soft' => 'bg-brand-50',
        'deep' => 'bg-brand-900 text-white',
    ];
    $headingId = $id ? $id.'-heading' : null;
@endphp

<section @if ($id) id="{{ $id }}" @endif @if ($headingId && $title) aria-labelledby="{{ $headingId }}" @endif
         {{ $attributes->class([$tones[$tone] ?? $tones['plain'], 'scroll-mt-24 py-16 sm:py-20']) }}>
    <x-container>
        @if ($eyebrow || $title || $intro)
            <header @class(['reveal mb-10 max-w-3xl', 'mx-auto text-center' => $center])>
                @if ($eyebrow)
                    <p @class([
                        'mb-3 text-sm font-extrabold uppercase tracking-widest',
                        'text-brand-800' => ! $deep,
                        'text-sun-300' => $deep,
                    ])>{{ $eyebrow }}</p>
                @endif
                @if ($title)
                    <h2 @if ($headingId) id="{{ $headingId }}" @endif @class([
                        'text-3xl sm:text-4xl',
                        'text-white' => $deep,
                    ])>{{ $title }}</h2>
                @endif
                @if ($intro)
                    <p @class(['mt-4 text-lg', 'text-ink-muted' => ! $deep, 'text-brand-100' => $deep])>{{ $intro }}</p>
                @endif
            </header>
        @endif

        {{ $slot }}
    </x-container>
</section>
