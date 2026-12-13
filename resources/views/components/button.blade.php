@props(['href' => null, 'variant' => 'primary', 'type' => 'button'])

@php
    $variants = [
        // Filled green with white text. Uses brand-700 (5.37:1), not brand-500 (3.56:1).
        'primary' => 'bg-brand-700 text-white hover:bg-brand-800',
        'secondary' => 'bg-white text-brand-800 ring-2 ring-inset ring-brand-700 hover:bg-brand-50',
        // Yellow is a fill; text is always dark ink (7.75:1).
        'accent' => 'bg-sun-500 text-ink hover:bg-sun-400',
        'ghost' => 'text-brand-800 hover:bg-brand-50',
    ];
    $classes = 'inline-flex min-h-12 items-center justify-center gap-2 rounded-full px-6 py-2.5 text-base font-extrabold motion-safe:transition-colors '
        .($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
