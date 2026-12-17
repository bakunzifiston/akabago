@props(['rows', 'tone' => 'brand', 'label' => null, 'id' => null])
{{-- Trend line with a soft area under it, as SVG. $rows: list of ['label' => string, 'value' => int] in time order.
     Every point has a tooltip title, and a screen-reader table carries the same numbers. --}}
@php
    $hex = ['brand' => '#2563EB', 'grow' => '#16A34A', 'sun' => '#F59E0B', 'coral' => '#F97316', 'learn' => '#38BDF8', 'magic' => '#8B5CF6', 'bloom' => '#F472B6'];
    $color = $hex[$tone] ?? $hex['brand'];
    $uid = $id ?? 'tr'.substr(md5(json_encode($rows).$tone), 0, 8);
    $n = count($rows);
    $max = max(1, (int) collect($rows)->max('value'));
    $top = ceil($max / max(1, ($max > 4 ? 4 : $max))) * ($max > 4 ? 4 : $max);
    $top = max($max, 1);
    $x0 = 30; $x1 = 292; $y0 = 104; $y1 = 14;
    $pts = [];
    foreach ($rows as $i => $row) {
        $x = $n === 1 ? ($x0 + $x1) / 2 : $x0 + ($x1 - $x0) * $i / ($n - 1);
        $y = $y0 - ($y0 - $y1) * $row['value'] / $top;
        $pts[] = [round($x, 1), round($y, 1), $row];
    }
    $line = collect($pts)->map(fn ($p, $i) => ($i === 0 ? 'M' : 'L').$p[0].' '.$p[1])->implode(' ');
    $area = $n > 0 ? $line.' L'.end($pts)[0].' '.$y0.' L'.$pts[0][0].' '.$y0.' Z' : '';
    $summary = ($label ? $label.': ' : '').collect($rows)->map(fn ($r) => $r['label'].' '.$r['value'])->implode(', ');
@endphp
<div {{ $attributes }}>
    <svg viewBox="0 0 300 120" class="h-auto w-full" role="img" aria-label="{{ $summary }}">
        <defs><linearGradient id="{{ $uid }}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="{{ $color }}" stop-opacity="0.28" /><stop offset="1" stop-color="{{ $color }}" stop-opacity="0" /></linearGradient></defs>
        @foreach ([0, 0.5, 1] as $g)
            @php $gy = round($y0 - ($y0 - $y1) * $g, 1); @endphp
            <line x1="{{ $x0 }}" y1="{{ $gy }}" x2="{{ $x1 }}" y2="{{ $gy }}" stroke="#E2E8F0" stroke-width="1" @if ($g > 0) stroke-dasharray="3 4" @endif />
            <text x="{{ $x0 - 6 }}" y="{{ $gy + 3 }}" text-anchor="end" font-size="9" fill="#64748B">{{ (int) round($top * $g) }}</text>
        @endforeach
        @if ($n > 1)<path d="{{ $area }}" fill="url(#{{ $uid }})" />@endif
        @if ($n > 1)<path d="{{ $line }}" fill="none" stroke="{{ $color }}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />@endif
        @foreach ($pts as [$px, $py, $row])
            <circle cx="{{ $px }}" cy="{{ $py }}" r="4" fill="#fff" stroke="{{ $color }}" stroke-width="2.5"><title>{{ $row['label'] }}: {{ $row['value'] }}</title></circle>
        @endforeach
    </svg>
    <div class="mt-1 flex justify-between pl-6 pr-1 text-xs font-bold text-ink-muted" aria-hidden="true">
        @foreach ($rows as $i => $row)<span @class(['hidden sm:inline' => $n > 6 && $i % 2 === 1])>{{ $row['label'] }}</span>@endforeach
    </div>
    <table class="sr-only"><caption>{{ $label }}</caption><tbody>@foreach ($rows as $row)<tr><th scope="row">{{ $row['label'] }}</th><td>{{ $row['value'] }}</td></tr>@endforeach</tbody></table>
</div>
