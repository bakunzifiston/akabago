@props(['n' => 1]) {{-- See it / Hear it / Recognize it / Build it / Master it --}}
<svg viewBox="0 0 320 220" fill="none" aria-hidden="true" focusable="false" {{ $attributes }}>
    <rect width="320" height="220" rx="26" fill="{{ ['#F0FDF4', '#FFF7E6', '#FFF7ED', '#EFF6FF', '#FEF3C7'][$n - 1] }}"/>
    @switch($n)
        @case(1) {{-- eye + apple --}}
            <path d="M40 110 Q110 40 180 110 Q110 180 40 110Z" fill="#fff" stroke="#16A34A" stroke-width="6"/>
            <circle cx="110" cy="110" r="30" fill="#2563EB"/><circle cx="110" cy="110" r="14" fill="#0F172A"/><circle cx="102" cy="102" r="5" fill="#fff"/>
            <circle cx="244" cy="126" r="44" fill="#F97316"/><path d="M244 82 q2-18 18-22" stroke="#16A34A" stroke-width="7" stroke-linecap="round"/><ellipse cx="262" cy="64" rx="12" ry="7" fill="#16A34A" transform="rotate(-30 262 64)"/>
            <circle cx="228" cy="114" r="7" fill="#fff" opacity=".4"/>
            @break
        @case(2) {{-- ear / speaker with waves --}}
            <rect x="56" y="82" width="64" height="64" rx="14" fill="#F59E0B"/><path d="M120 92 L168 62 V166 L120 136Z" fill="#F59E0B"/>
            <path d="M192 90 q22 20 0 40 M214 72 q38 38 0 76 M236 56 q54 56 0 108" stroke="#16A34A" stroke-width="8" stroke-linecap="round"/>
            <text x="88" y="124" text-anchor="middle" font-size="30" font-weight="900" fill="#0F172A">ba</text>
            @break
        @case(3) {{-- match picture to letter --}}
            <rect x="30" y="64" width="84" height="92" rx="16" fill="#fff"/><circle cx="72" cy="110" r="26" fill="#F97316"/><path d="M72 84 q2-12 14-14" stroke="#16A34A" stroke-width="6" stroke-linecap="round"/>
            <rect x="206" y="64" width="84" height="92" rx="16" fill="#fff"/><text x="248" y="130" text-anchor="middle" font-size="64" font-weight="900" fill="#1D4ED8">A</text>
            <path d="M120 110 H200" stroke="#16A34A" stroke-width="7" stroke-linecap="round" stroke-dasharray="2 14"/><circle cx="160" cy="110" r="17" fill="#16A34A"/><path d="M152 110 l6 7 11-14" stroke="#fff" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
            @break
        @case(4) {{-- letters into a word --}}
            <g font-size="44" font-weight="900" text-anchor="middle">
                <rect x="30" y="76" width="64" height="72" rx="14" fill="#F59E0B"/><text x="62" y="126" fill="#0F172A">K</text>
                <rect x="104" y="76" width="64" height="72" rx="14" fill="#2563EB"/><text x="136" y="126" fill="#fff">A</text>
                <rect x="178" y="76" width="64" height="72" rx="14" fill="#F97316"/><text x="210" y="126" fill="#0F172A">N</text>
            </g>
            <rect x="252" y="76" width="44" height="72" rx="14" fill="#fff" stroke="#16A34A" stroke-width="5" stroke-dasharray="9 8"/><text x="274" y="124" text-anchor="middle" font-size="40" font-weight="900" fill="#16A34A" opacity=".5">?</text>
            <path d="M30 172 H296" stroke="#BFDBFE" stroke-width="6" stroke-linecap="round"/>
            @break
        @case(5) {{-- trophy / stars and bars --}}
            <path d="M118 52 H202 V102 Q202 140 160 148 Q118 140 118 102Z" fill="#F59E0B"/><path d="M118 66 H92 Q92 104 124 108 M202 66 H228 Q228 104 196 108" stroke="#F59E0B" stroke-width="9" stroke-linecap="round"/>
            <rect x="146" y="146" width="28" height="24" fill="#F59E0B"/><rect x="124" y="168" width="72" height="16" rx="8" fill="#0F172A"/>
            <path d="M160 70l7 15 16 2-12 11 4 16-15-9-15 9 4-16-12-11 16-2z" fill="#fff"/>
            <x-art.star x="40" y="40" width="30" height="30"/><x-art.star x="252" y="52" width="34" height="34"/><x-art.star x="258" y="132" width="20" height="20"/>
            @break
    @endswitch
</svg>
