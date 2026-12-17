@props(['n' => 1]) {{-- Illustration of a PLANNED printable card. Not a real sample. --}}
<svg viewBox="0 0 200 250" fill="none" aria-hidden="true" focusable="false" {{ $attributes }}>
    <rect x="6" y="8" width="188" height="236" rx="18" fill="#0F172A" opacity=".08"/>
    <rect x="2" y="2" width="188" height="236" rx="18" fill="#fff" stroke="{{ ['#16A34A', '#F59E0B', '#8B5CF6', '#2563EB', '#F97316'][$n - 1] }}" stroke-width="7"/>
    @switch($n)
        @case(1)
            <text x="96" y="132" text-anchor="middle" font-size="108" font-weight="900" fill="#16A34A">Aa</text>
            <path d="M44 164 H148 M44 188 H148" stroke="#DCFCE7" stroke-width="5" stroke-linecap="round"/><circle cx="96" cy="46" r="14" fill="#F59E0B"/><circle cx="96" cy="46" r="6" fill="#fff"/>
            @break
        @case(2)
            <circle cx="70" cy="110" r="36" fill="#F97316"/><path d="M70 74 q2-16 18-20" stroke="#16A34A" stroke-width="7" stroke-linecap="round"/><circle cx="148" cy="120" r="26" fill="#F59E0B"/><path d="M120 162 q28 -34 56 0Z" fill="#2563EB"/>
            <rect x="34" y="186" width="124" height="14" rx="7" fill="#FEF3C7"/><rect x="34" y="208" width="84" height="10" rx="5" fill="#F0FDF4"/>
            @break
        @case(3)
            <rect x="30" y="34" width="62" height="62" rx="12" fill="#FEF3C7"/><rect x="108" y="34" width="62" height="62" rx="12" fill="#DCFCE7"/><circle cx="61" cy="65" r="14" fill="#F59E0B"/><path d="M122 80 L139 48 L156 80Z" fill="#16A34A"/>
            <path d="M44 128 H156 M44 148 H156 M44 168 H112" stroke="#BFDBFE" stroke-width="6" stroke-linecap="round"/><path d="M44 196 H156" stroke="#F97316" stroke-width="6" stroke-linecap="round" stroke-dasharray="1 12"/>
            @break
        @case(4)
            <text x="96" y="104" text-anchor="middle" font-size="84" font-weight="900" fill="#1D4ED8">3</text>
            <g fill="#F97316"><circle cx="54" cy="150" r="13"/><circle cx="96" cy="150" r="13"/><circle cx="138" cy="150" r="13"/></g><g fill="#F97316" opacity=".25"><circle cx="54" cy="192" r="13"/><circle cx="96" cy="192" r="13"/><circle cx="138" cy="192" r="13"/></g>
            @break
        @case(5)
            <circle cx="96" cy="84" r="30" fill="#F59E0B"/><g stroke="#F59E0B" stroke-width="6" stroke-linecap="round"><path d="M96 34v-8M96 142v-8M46 84h-8M154 84h8M60 48l-6-6M132 120l6 6M132 48l6-6M60 120l-6 6"/></g>
            <path d="M50 182 Q96 150 142 182" stroke="#16A34A" stroke-width="9" stroke-linecap="round"/><circle cx="62" cy="206" r="9" fill="#F97316"/><circle cx="96" cy="206" r="9" fill="#2563EB"/><circle cx="130" cy="206" r="9" fill="#16A34A"/>
            @break
    @endswitch
</svg>
