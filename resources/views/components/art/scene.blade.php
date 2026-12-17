@props(['type' => 'children']) {{-- children | parents | teachers --}}
<svg viewBox="0 0 300 200" fill="none" aria-hidden="true" focusable="false" {{ $attributes->class('overflow-hidden rounded-3xl') }}>
    @switch($type)
        @case('children')
            <rect width="300" height="200" rx="24" fill="#FEF3C7"/>
            <circle cx="244" cy="44" r="22" fill="#F59E0B"/><path d="M0 160 Q80 130 150 150 T300 144 V200 H0Z" fill="#16A34A" opacity=".3"/>
            <x-art.friend pose="celebrate" x="8" y="22" width="92" height="124"/>
            <x-art.kanyana pose="celebrate" x="86" y="22" width="92" height="124"/>
            <x-art.blocks x="192" y="80" width="92" height="77"/>
            <x-art.star x="196" y="26" width="26" height="26"/>
            @break
        @case('parents')
            <rect width="300" height="200" rx="24" fill="#FDF2F8"/>
            <path d="M156 100 L216 46 L276 100 V176 H156Z" fill="#fff"/><path d="M146 104 L216 38 L286 104" stroke="#F9A8D4" stroke-width="10" stroke-linecap="round" stroke-linejoin="round"/>
            <rect x="200" y="132" width="32" height="44" rx="7" fill="#F59E0B"/><rect x="170" y="108" width="22" height="22" rx="5" fill="#BFDBFE"/><rect x="240" y="108" width="22" height="22" rx="5" fill="#BFDBFE"/>
            <path d="M216 86c-7-11-14-1-7 6l7 7 7-7c7-7 0-17-7-6z" fill="#F472B6"/>
            <path d="M0 176 H300" stroke="#FBCFE8" stroke-width="6"/>
            <x-art.friend pose="read" x="18" y="14" width="112" height="152"/>
            @break
        @case('teachers')
            <rect width="300" height="200" rx="24" fill="#DBEAFE"/>
            <rect x="26" y="26" width="248" height="120" rx="12" fill="#0F172A"/><rect x="34" y="34" width="232" height="104" rx="8" fill="#1E293B"/>
            <g fill="#fff" opacity=".22"><rect x="52" y="52" width="132" height="12" rx="6"/><rect x="52" y="78" width="132" height="12" rx="6"/><rect x="52" y="104" width="132" height="12" rx="6"/></g>
            <rect x="52" y="52" width="96" height="12" rx="6" fill="#F59E0B"/><rect x="52" y="78" width="62" height="12" rx="6" fill="#4ADE80"/><rect x="52" y="104" width="112" height="12" rx="6" fill="#F97316"/>
            <circle cx="228" cy="86" r="26" fill="none" stroke="#fff" stroke-opacity=".25" stroke-width="12"/><path d="M228 60 a26 26 0 0 1 24 36" stroke="#F59E0B" stroke-width="12" stroke-linecap="round"/>
            <path d="M0 168 H300" stroke="#BFDBFE" stroke-width="6"/><rect x="44" y="150" width="212" height="10" rx="5" fill="#1D4ED8"/>
            <x-art.pencil x="190" y="170" width="84" height="21"/>
            @break
    @endswitch
</svg>
