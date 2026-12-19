@props(['letter' => 'A', 'tone' => 'sun']) {{-- sun | brand | grow | coral | magic | learn --}}
{{-- An isometric toy block: three lit faces (light top, mid left, dark right) give it a solid, 3D look. Decorative. --}}
@php
    $faces = [
        'sun' => ['#FDE68A', '#F59E0B', '#D97706', '#0F172A'],
        'brand' => ['#93C5FD', '#2563EB', '#1D4ED8', '#FFFFFF'],
        'grow' => ['#86EFAC', '#16A34A', '#15803D', '#FFFFFF'],
        'coral' => ['#FDBA74', '#F97316', '#EA580C', '#0F172A'],
        'magic' => ['#C4B5FD', '#8B5CF6', '#7C3AED', '#FFFFFF'],
        'learn' => ['#7DD3FC', '#38BDF8', '#0EA5E9', '#0F172A'],
    ][$tone] ?? null;
    [$top, $left, $right, $ink] = $faces;
    $uid = 'cube'.substr(md5($letter.$tone.microtime()), 0, 6);
@endphp
<svg viewBox="0 0 100 112" fill="none" aria-hidden="true" focusable="false" {{ $attributes }}>
    <defs>
        <linearGradient id="{{ $uid }}t" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fff" stop-opacity=".7" /><stop offset="1" stop-color="{{ $top }}" /></linearGradient>
        <linearGradient id="{{ $uid }}l" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="{{ $left }}" /><stop offset="1" stop-color="{{ $right }}" stop-opacity=".9" /></linearGradient>
        <linearGradient id="{{ $uid }}r" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{{ $right }}" /><stop offset="1" stop-color="#0F172A" stop-opacity=".35" /></linearGradient>
    </defs>
    <ellipse cx="50" cy="104" rx="34" ry="6" fill="#0F172A" opacity=".14" />
    <g stroke-linejoin="round" stroke="#fff" stroke-opacity=".5" stroke-width="1.5">
        <path d="M8 30 L50 8 L92 30 L50 52 Z" fill="url(#{{ $uid }}t)" />
        <path d="M8 30 L50 52 L50 100 L8 78 Z" fill="url(#{{ $uid }}l)" />
        <path d="M50 52 L92 30 L92 78 L50 100 Z" fill="url(#{{ $uid }}r)" />
    </g>
    <g transform="matrix(1 0.52 0 1 8 30)"><text x="21" y="38" text-anchor="middle" font-size="32" font-weight="900" fill="{{ $ink }}">{{ $letter }}</text></g>
</svg>
