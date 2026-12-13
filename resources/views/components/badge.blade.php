@props(['tone' => 'brand']) {{-- brand | sun | coral | learn | ink --}}

@php
    // Every pairing below is dark-on-light or light-on-dark with at least 4.5:1 contrast.
    $tones = [
        'brand' => 'bg-brand-100 text-brand-900',
        'sun' => 'bg-sun-100 text-sun-700',
        'coral' => 'bg-coral-100 text-coral-700',
        'learn' => 'bg-learn-100 text-learn-800',
        'ink' => 'bg-ink text-white',
    ];
@endphp

<span {{ $attributes->class(['inline-flex items-center rounded-full px-3 py-1 text-xs font-extrabold uppercase tracking-wide', $tones[$tone] ?? $tones['brand']]) }}>{{ $slot }}</span>
