@props(['rows', 'tone' => 'brand', 'unit' => ''])
{{-- Horizontal bars drawn as SVG (attributes, not inline styles, so the strict content security policy is happy).
     $rows: list of ['label' => string, 'value' => int]. The text list below carries the same numbers for screen readers. --}}
@php
    $fills = ['brand' => '#2563EB', 'grow' => '#16A34A', 'sun' => '#F59E0B', 'coral' => '#F97316', 'learn' => '#38BDF8', 'magic' => '#8B5CF6'];
    $fill = $fills[$tone] ?? $fills['brand'];
    $cycle = ['#2563EB', '#F97316', '#16A34A', '#8B5CF6', '#F59E0B', '#38BDF8', '#F472B6'];
    $max = max(1, (int) collect($rows)->max('value'));
@endphp
<ul class="space-y-3">
    @foreach ($rows as $i => $row)
        @php $w = $row['value'] === 0 ? 0 : max(2, (int) round(($row['value'] / $max) * 100)); @endphp
        <li>
            <div class="flex items-baseline justify-between gap-3 text-sm"><span class="truncate font-bold">{{ $row['label'] }}</span><span class="font-extrabold tabular-nums">{{ $row['value'] }}{{ $unit }}</span></div>
            <svg viewBox="0 0 100 4" preserveAspectRatio="none" class="mt-1 h-2 w-full" role="img" aria-label="{{ $row['label'] }}: {{ $row['value'] }}{{ $unit }}">
                <rect width="100" height="4" rx="2" fill="#E2E8F0" />
                @if ($w > 0)<rect width="{{ $w }}" height="4" rx="2" fill="{{ $tone === 'rainbow' ? $cycle[$i % count($cycle)] : $fill }}" />@endif
            </svg>
        </li>
    @endforeach
</ul>
