@props(['pose' => 'wave', 'shirt' => '#2563EB']) {{-- wave | celebrate | read | walk | hold --}}
{{-- A friend for Kanyana: unnamed boy, same proportions and poses. Fictional. --}}
<svg viewBox="0 0 200 270" fill="none" aria-hidden="true" focusable="false" {{ $attributes }}>
    <ellipse cx="100" cy="258" rx="58" ry="8" fill="#0F172A" opacity=".12"/>
    {{-- legs and shoes --}}
    @if ($pose === 'walk')
        <path d="M84 206 L66 244 M116 206 L134 240" stroke="#9A6040" stroke-width="14" stroke-linecap="round"/>
        <ellipse cx="60" cy="249" rx="15" ry="8" fill="#1E293B"/><ellipse cx="141" cy="245" rx="15" ry="8" fill="#1E293B"/>
    @else
        <path d="M84 206 V246 M116 206 V246" stroke="#9A6040" stroke-width="14" stroke-linecap="round"/>
        <ellipse cx="80" cy="251" rx="15" ry="8" fill="#1E293B"/><ellipse cx="120" cy="251" rx="15" ry="8" fill="#1E293B"/>
    @endif
    {{-- arms (behind dress) --}}
    @switch($pose)
        @case('celebrate')
            <path d="M70 140 L40 92 M130 140 L160 92" stroke="#9A6040" stroke-width="13" stroke-linecap="round"/>
            @break
        @case('wave')
            <path d="M70 142 L52 190" stroke="#9A6040" stroke-width="13" stroke-linecap="round"/>
            <path d="M130 140 L158 96" stroke="#9A6040" stroke-width="13" stroke-linecap="round"/>
            @break
        @case('walk')
            <path d="M70 142 L48 178 M130 142 L156 170" stroke="#9A6040" stroke-width="13" stroke-linecap="round"/>
            @break
        @default
            <path d="M70 142 L62 184 M130 142 L138 184" stroke="#9A6040" stroke-width="13" stroke-linecap="round"/>
    @endswitch
    {{-- tee and shorts --}}
    <path d="M66 126 Q100 114 134 126 L142 180 Q100 190 58 180 Z" fill="{{ $shirt }}"/>
    <path d="M60 156 Q100 166 140 156" stroke="#fff" stroke-width="6" stroke-linecap="round" opacity=".6"/>
    <path d="M62 178 Q100 188 138 178 L144 214 H104 L100 202 L96 214 H56 Z" fill="#F59E0B"/>
    {{-- head, hair --}}
    <rect x="92" y="112" width="16" height="18" rx="6" fill="#9A6040"/>
    <circle cx="100" cy="82" r="44" fill="#9A6040"/>
    <path d="M55 80 Q50 34 100 34 Q150 34 145 80 Q130 56 100 56 Q70 56 55 80Z" fill="#2B1B14"/>
    {{-- face --}}
    <circle cx="84" cy="88" r="5" fill="#0F172A"/><circle cx="116" cy="88" r="5" fill="#0F172A"/>
    <circle cx="86" cy="86" r="1.6" fill="#fff"/><circle cx="118" cy="86" r="1.6" fill="#fff"/>
    <circle cx="72" cy="102" r="7" fill="#F9A8D4" opacity=".85"/><circle cx="128" cy="102" r="7" fill="#F9A8D4" opacity=".85"/>
    <path d="M88 102 Q100 116 112 102" stroke="#0F172A" stroke-width="4" stroke-linecap="round"/>
    {{-- hands and props in front --}}
    @switch($pose)
        @case('wave')
            <circle cx="52" cy="192" r="8" fill="#9A6040"/><circle cx="160" cy="92" r="9" fill="#9A6040"/>
            @break
        @case('celebrate')
            <circle cx="38" cy="88" r="9" fill="#9A6040"/><circle cx="162" cy="88" r="9" fill="#9A6040"/>
            @break
        @case('read')
            <rect x="52" y="160" width="96" height="58" rx="7" fill="#2563EB"/>
            <path d="M100 164 V214" stroke="#fff" stroke-width="3"/>
            <rect x="58" y="166" width="38" height="46" rx="4" fill="#fff"/><rect x="104" y="166" width="38" height="46" rx="4" fill="#fff"/>
            <path d="M64 178 H90 M64 188 H86 M110 178 H136 M110 188 H132" stroke="#93C5FD" stroke-width="4" stroke-linecap="round"/>
            <circle cx="64" cy="190" r="8" fill="#9A6040" opacity="0"/>
            @break
        @case('hold')
            <rect x="124" y="150" width="44" height="58" rx="7" fill="#fff" stroke="#0F172A" stroke-width="3" transform="rotate(8 146 179)"/>
            <text x="146" y="190" text-anchor="middle" font-size="30" font-weight="900" fill="#16A34A" transform="rotate(8 146 179)">A</text>
            <circle cx="138" cy="186" r="8" fill="#9A6040"/>
            @break
        @default
            <circle cx="62" cy="186" r="8" fill="#9A6040"/><circle cx="138" cy="186" r="8" fill="#9A6040"/>
    @endswitch
</svg>
