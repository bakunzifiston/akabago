@props(['n' => 1]) {{-- Kanyana's five story scenes. Fictional character, illustrative. --}}
<svg viewBox="0 0 280 210" fill="none" aria-hidden="true" focusable="false" {{ $attributes }}>
    @php $sky = ['#FFEDD5', '#FEF3C7', '#DCFCE7', '#DBEAFE', '#DCFCE7'][$n - 1]; @endphp
    <rect width="280" height="210" rx="22" fill="{{ $sky }}"/>
    <path d="M0 170 Q70 146 140 164 T280 158 V210 H0Z" fill="#16A34A" opacity=".28"/>
    @switch($n)
        @case(1) {{-- the challenge: a wobbly letter and a small cloud --}}
            <x-art.cloud x="170" y="22" width="80" height="40" opacity=".9"/>
            <g transform="rotate(14 214 110)"><rect x="188" y="84" width="54" height="54" rx="10" fill="#fff"/><text x="215" y="125" text-anchor="middle" font-size="38" font-weight="900" fill="#F97316">b?</text></g>
            <path d="M176 70 q6-12 14 0 M236 66 q6-12 14 0" stroke="#0F172A" stroke-width="3" stroke-linecap="round" opacity=".35"/>
            <x-art.kanyana pose="walk" x="30" y="14" width="118" height="160"/>
            @break
        @case(2) {{-- a better fit: teacher notices, light bulb --}}
            <circle cx="214" cy="66" r="24" fill="#F59E0B"/><path d="M206 92h16v8h-16z" fill="#F59E0B"/><path d="M205 62l7 8 7-12 7 8" stroke="#0F172A" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M214 24v-8M186 38l-6-6M242 38l6-6M178 66h-8M250 66h8" stroke="#F59E0B" stroke-width="4" stroke-linecap="round"/>
            <x-art.kanyana pose="hold" x="40" y="14" width="118" height="160"/>
            <x-art.blocks x="168" y="118" width="84" height="70"/>
            @break
        @case(3) {{-- practice at home: house, book --}}
            <path d="M178 112 L218 74 L258 112 V178 H178Z" fill="#fff"/><path d="M170 116 L218 68 L266 116" stroke="#F97316" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"/>
            <rect x="204" y="140" width="28" height="38" rx="6" fill="#F59E0B"/><rect x="186" y="122" width="20" height="18" rx="4" fill="#BFDBFE"/>
            <path d="M218 98c-6-9-12-1-6 5l6 6 6-6c6-6 0-14-6-5z" fill="#F97316"/>
            <x-art.kanyana pose="read" x="28" y="14" width="124" height="168"/>
            @break
        @case(4) {{-- support from her teacher: board with progress bars --}}
            <rect x="150" y="44" width="108" height="78" rx="10" fill="#0F172A"/><rect x="156" y="50" width="96" height="66" rx="6" fill="#1E293B"/>
            <rect x="164" y="62" width="74" height="9" rx="4.5" fill="#fff" opacity=".25"/><rect x="164" y="62" width="52" height="9" rx="4.5" fill="#F59E0B"/>
            <rect x="164" y="80" width="74" height="9" rx="4.5" fill="#fff" opacity=".25"/><rect x="164" y="80" width="34" height="9" rx="4.5" fill="#4ADE80"/>
            <rect x="164" y="98" width="74" height="9" rx="4.5" fill="#fff" opacity=".25"/><rect x="164" y="98" width="62" height="9" rx="4.5" fill="#F97316"/>
            <path d="M170 124v38M238 124v38" stroke="#0F172A" stroke-width="5" stroke-linecap="round"/>
            <x-art.kanyana pose="wave" x="30" y="14" width="118" height="160"/>
            @break
        @case(5) {{-- real progress: celebrates, stars --}}
            <x-art.star x="40" y="24" width="30" height="30"/><x-art.star x="214" y="36" width="36" height="36"/><x-art.star x="226" y="104" width="22" height="22"/>
            <rect x="170" y="130" width="74" height="40" rx="8" fill="#fff"/><text x="207" y="158" text-anchor="middle" font-size="22" font-weight="900" fill="#16A34A">Aka!</text>
            <x-art.kanyana pose="celebrate" x="42" y="12" width="122" height="164"/>
            @break
    @endswitch
</svg>
