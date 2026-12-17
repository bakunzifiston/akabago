@props(['rows', 'tone' => 'brand', 'label' => null])
{{-- A tiny trend with no axes (for a card). $rows: list of ints in time order. --}}
@php
    $hex = ['brand' => '#2563EB', 'grow' => '#16A34A', 'sun' => '#F59E0B', 'coral' => '#F97316', 'learn' => '#38BDF8', 'magic' => '#8B5CF6', 'bloom' => '#F472B6'];
    $color = $hex[$tone] ?? $hex['brand'];
    $vals = array_values($rows);
    $n = count($vals);
    $max = max(1, max($vals ?: [0]));
    $pts = [];
    foreach ($vals as $i => $v) {
        $pts[] = [round($n > 1 ? 4 + 92 * $i / ($n - 1) : 50, 1), round(21 - 18 * $v / $max, 1)];
    }
    $poly = collect($pts)->map(fn ($p) => $p[0].','.$p[1])->implode(' ');
@endphp
<svg viewBox="0 0 100 24" {{ $attributes->class('h-8 w-24') }} role="img" aria-label="{{ ($label ? $label.': ' : '').implode(', ', $vals) }}">
    <line x1="2" y1="22.5" x2="98" y2="22.5" stroke="#E2E8F0" stroke-width="0.8" />
    @if ($n > 1)<polyline points="{{ $poly }}" fill="none" stroke="{{ $color }}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />@endif
    @if ($n > 0)<circle cx="{{ end($pts)[0] }}" cy="{{ end($pts)[1] }}" r="2.6" fill="{{ $color }}" />@endif
</svg>
