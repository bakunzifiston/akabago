@props(['href' => null, 'variant' => 'primary', 'type' => 'button'])

@php
    $variants = [
        // Primary Blue (#2563EB, brand-600) with white text: 5.17:1.
        'primary' => 'bg-brand-600 text-white shadow-soft hover:-translate-y-px hover:bg-brand-700',
        'secondary' => 'bg-white text-brand-800 ring-2 ring-inset ring-brand-600 hover:bg-brand-50',
        'success' => 'bg-grow-600 text-white shadow-soft hover:bg-grow-700',
        'danger' => 'bg-white text-coral-700 ring-2 ring-inset ring-coral-600 hover:bg-coral-50',
        // Yellow is a fill; text is always dark ink (7.75:1).
        'accent' => 'bg-sun-500 text-ink shadow-soft hover:bg-sun-400',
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
