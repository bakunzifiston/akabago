@props(['name', 'size' => 'md'])
@php
    $initials = collect(preg_split('/\s+/u', trim((string) $name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    $sizes = ['sm' => 'size-8 text-xs', 'md' => 'size-10 text-sm', 'lg' => 'size-14 text-lg'];
    $tones = ['bg-brand-100 text-brand-700', 'bg-grow-100 text-grow-700', 'bg-sun-100 text-sun-700', 'bg-coral-100 text-coral-700', 'bg-magic-100 text-magic-700', 'bg-bloom-100 text-bloom-700', 'bg-learn-100 text-learn-800'];
    $tone = $tones[crc32((string) $name) % count($tones)];
@endphp
<span aria-hidden="true" {{ $attributes->class(['inline-grid shrink-0 place-items-center rounded-full font-black', $sizes[$size] ?? $sizes['md'], $tone]) }}>{{ $initials }}</span>
