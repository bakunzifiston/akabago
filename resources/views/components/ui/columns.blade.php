@props(['rows', 'tone' => 'brand'])
{{-- Small column chart as SVG. $rows: list of ['label' => string, 'value' => int]. Values are also printed under each column. --}}
@php
    $fills = ['brand' => '#2563EB', 'grow' => '#16A34A', 'sun' => '#F59E0B', 'coral' => '#F97316', 'learn' => '#38BDF8', 'magic' => '#8B5CF6'];
    $fill = $fills[$tone] ?? $fills['brand'];
    $max = max(1, (int) collect($rows)->max('value'));
    $n = max(1, count($rows));
    $slot_w = 100 / $n;
@endphp
<div>
    <svg viewBox="0 0 100 40" preserveAspectRatio="none" class="h-28 w-full" role="img" aria-label="{{ collect($rows)->map(fn ($r) => $r['label'].': '.$r['value'])->implode(', ') }}">
        <line x1="0" y1="39.5" x2="100" y2="39.5" stroke="#E2E8F0" stroke-width="0.6" />
        @foreach ($rows as $i => $row)
            @php $h = $row['value'] === 0 ? 0.8 : max(2, round(($row['value'] / $max) * 36, 2)); @endphp
            <rect x="{{ round($i * $slot_w + $slot_w * 0.2, 2) }}" y="{{ round(39 - $h, 2) }}" width="{{ round($slot_w * 0.6, 2) }}" height="{{ $h }}" rx="1.2" fill="{{ $row['value'] === 0 ? '#CBD5E1' : $fill }}" />
        @endforeach
    </svg>
    <ol class="mt-1 flex flex-wrap justify-between gap-x-2 gap-y-1 text-center text-xs text-ink-muted">
        @foreach ($rows as $row)<li>{{ $row['label'] }} <span class="font-extrabold tabular-nums text-ink">{{ $row['value'] }}</span></li>@endforeach
    </ol>
</div>
