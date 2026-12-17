@props(['pose' => 'wave']) {{-- wave | celebrate | read | walk | hold --}}
{{-- Kanyana: the one illustrated character. Fictional. Same proportions in every pose. --}}
<svg viewBox="0 0 200 270" fill="none" aria-hidden="true" focusable="false" {{ $attributes }}>
    <ellipse cx="100" cy="258" rx="58" ry="8" fill="#0F172A" opacity=".12"/>
    {{-- legs and shoes --}}
    @if ($pose === 'walk')
        <path d="M84 206 L66 244 M116 206 L134 240" stroke="#8B5A3C" stroke-width="14" stroke-linecap="round"/>
        <ellipse cx="60" cy="249" rx="15" ry="8" fill="#16A34A"/><ellipse cx="141" cy="245" rx="15" ry="8" fill="#16A34A"/>
    @else
        <path d="M84 206 V246 M116 206 V246" stroke="#8B5A3C" stroke-width="14" stroke-linecap="round"/>
        <ellipse cx="80" cy="251" rx="15" ry="8" fill="#16A34A"/><ellipse cx="120" cy="251" rx="15" ry="8" fill="#16A34A"/>
    @endif
    {{-- arms (behind dress) --}}
    @switch($pose)
        @case('celebrate')
            <path d="M70 140 L40 92 M130 140 L160 92" stroke="#8B5A3C" stroke-width="13" stroke-linecap="round"/>
            @break
        @case('wave')
            <path d="M70 142 L52 190" stroke="#8B5A3C" stroke-width="13" stroke-linecap="round"/>
            <path d="M130 140 L158 96" stroke="#8B5A3C" stroke-width="13" stroke-linecap="round"/>
            @break
        @case('walk')
            <path d="M70 142 L48 178 M130 142 L156 170" stroke="#8B5A3C" stroke-width="13" stroke-linecap="round"/>
            @break
        @default
            <path d="M70 142 L62 184 M130 142 L138 184" stroke="#8B5A3C" stroke-width="13" stroke-linecap="round"/>
    @endswitch
    {{-- dress --}}
    <path d="M72 124 Q100 112 128 124 L152 216 Q100 232 48 216 Z" fill="#8B5CF6"/>
    <path d="M60 188 Q100 202 140 188" stroke="#fff" stroke-width="5" stroke-linecap="round" opacity=".55"/>
    <circle cx="100" cy="150" r="5" fill="#F59E0B"/><circle cx="100" cy="170" r="5" fill="#F59E0B"/>
    {{-- hair puffs behind head, head, hair cap --}}
    <circle cx="60" cy="50" r="21" fill="#2B1B14"/><circle cx="140" cy="50" r="21" fill="#2B1B14"/>
    <rect x="92" y="112" width="16" height="18" rx="6" fill="#8B5A3C"/>
    <circle cx="100" cy="82" r="44" fill="#8B5A3C"/>
    <path d="M56 78 Q58 36 100 36 Q142 36 144 78 Q124 56 100 58 Q76 56 56 78Z" fill="#2B1B14"/>
    <circle cx="60" cy="50" r="7" fill="#F59E0B"/><circle cx="140" cy="50" r="7" fill="#F59E0B"/>
    {{-- face --}}
    <circle cx="84" cy="88" r="5" fill="#0F172A"/><circle cx="116" cy="88" r="5" fill="#0F172A"/>
    <circle cx="86" cy="86" r="1.6" fill="#fff"/><circle cx="118" cy="86" r="1.6" fill="#fff"/>
    <circle cx="72" cy="102" r="7" fill="#F9A8D4" opacity=".85"/><circle cx="128" cy="102" r="7" fill="#F9A8D4" opacity=".85"/>
    <path d="M88 102 Q100 116 112 102" stroke="#0F172A" stroke-width="4" stroke-linecap="round"/>
    {{-- hands and props in front --}}
    @switch($pose)
        @case('wave')
            <circle cx="52" cy="192" r="8" fill="#8B5A3C"/><circle cx="160" cy="92" r="9" fill="#8B5A3C"/>
            @break
        @case('celebrate')
            <circle cx="38" cy="88" r="9" fill="#8B5A3C"/><circle cx="162" cy="88" r="9" fill="#8B5A3C"/>
            @break
        @case('read')
            <rect x="52" y="160" width="96" height="58" rx="7" fill="#2563EB"/>
            <path d="M100 164 V214" stroke="#fff" stroke-width="3"/>
            <rect x="58" y="166" width="38" height="46" rx="4" fill="#fff"/><rect x="104" y="166" width="38" height="46" rx="4" fill="#fff"/>
            <path d="M64 178 H90 M64 188 H86 M110 178 H136 M110 188 H132" stroke="#93C5FD" stroke-width="4" stroke-linecap="round"/>
            <circle cx="64" cy="190" r="8" fill="#8B5A3C" opacity="0"/>
            @break
        @case('hold')
            <rect x="124" y="150" width="44" height="58" rx="7" fill="#fff" stroke="#0F172A" stroke-width="3" transform="rotate(8 146 179)"/>
            <text x="146" y="190" text-anchor="middle" font-size="30" font-weight="900" fill="#16A34A" transform="rotate(8 146 179)">A</text>
            <circle cx="138" cy="186" r="8" fill="#8B5A3C"/>
            @break
        @default
            <circle cx="62" cy="186" r="8" fill="#8B5A3C"/><circle cx="138" cy="186" r="8" fill="#8B5A3C"/>
    @endswitch
</svg>
