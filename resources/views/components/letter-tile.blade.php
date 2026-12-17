@props(['tone' => 'brand'])

@php
    // Fill + dark ink text. Decorative motif: letters, sounds, numbers.
    $tones = [
        'brand' => 'bg-brand-500 text-white',   // white on #2563EB 5.17:1
        'sun' => 'bg-sun-500 text-ink',
        'coral' => 'bg-coral-500 text-ink',
        'learn' => 'bg-learn-700 text-white',
    ];
@endphp

<span aria-hidden="true" {{ $attributes->class([
    'grid aspect-square place-items-center rounded-2xl text-5xl font-black shadow-soft sm:text-6xl',
    $tones[$tone] ?? $tones['brand'],
]) }}>{{ $slot }}</span>
