@props(['rows', 'label' => null])
{{-- Pie/donut chart as SVG. $rows: list of ['label' => string, 'value' => int, 'tone' => brand|grow|sun|coral|learn|magic|bloom].
     Drawn with stroke-dasharray on a circle whose circumference is exactly 100, so each value maps straight to a share.
     The legend lists the same numbers as text, so the chart is never the only way to read them. --}}
@php
    $hex = ['brand' => '#2563EB', 'grow' => '#16A34A', 'sun' => '#F59E0B', 'coral' => '#F97316', 'learn' => '#38BDF8', 'magic' => '#8B5CF6', 'bloom' => '#F472B6'];
    $total = (int) collect($rows)->sum('value');
    $offset = 25; // start at 12 o'clock
    $segments = [];
    foreach ($rows as $row) {
        if ($total === 0 || $row['value'] === 0) {
            continue;
        }
        $pct = $row['value'] / $total * 100;
        $gap = count(array_filter($rows, fn ($r) => $r['value'] > 0)) > 1 ? 0.8 : 0;
        $segments[] = ['dash' => round(max(0.4, $pct - $gap), 2), 'rest' => round(100 - max(0.4, $pct - $gap), 2), 'offset' => round($offset, 2), 'color' => $hex[$row['tone']] ?? $hex['brand']];
        $offset -= $pct;
    }
@endphp
<div {{ $attributes->class('flex flex-wrap items-center gap-6') }}>
    <svg viewBox="0 0 42 42" class="size-36 shrink-0" role="img" aria-label="{{ ($label ? $label.': ' : '').collect($rows)->map(fn ($r) => $r['label'].' '.$r['value'])->implode(', ') }}">
        <circle cx="21" cy="21" r="15.9155" fill="none" stroke="#E2E8F0" stroke-width="5" />
        @foreach ($segments as $seg)
            <circle cx="21" cy="21" r="15.9155" fill="none" stroke="{{ $seg['color'] }}" stroke-width="5" stroke-dasharray="{{ $seg['dash'] }} {{ $seg['rest'] }}" stroke-dashoffset="{{ $seg['offset'] }}" />
        @endforeach
        <text x="21" y="22.5" text-anchor="middle" font-size="7" font-weight="900" fill="#0F172A">{{ $total }}</text>
    </svg>
    <ul class="min-w-40 flex-1 space-y-2">
        @foreach ($rows as $row)
            <li class="flex items-center justify-between gap-3 text-sm">
                <span class="flex min-w-0 items-center gap-2"><span aria-hidden="true" class="size-3 shrink-0 rounded-full {{ ['brand' => 'bg-brand-500', 'grow' => 'bg-grow-500', 'sun' => 'bg-sun-500', 'coral' => 'bg-coral-500', 'learn' => 'bg-learn-500', 'magic' => 'bg-magic-500', 'bloom' => 'bg-bloom-300'][$row['tone']] ?? 'bg-brand-500' }}"></span><span class="font-bold leading-tight">{{ $row["label"] }}</span></span>
                <span class="font-extrabold tabular-nums">{{ $row['value'] }}</span>
            </li>
        @endforeach
    </ul>
</div>
