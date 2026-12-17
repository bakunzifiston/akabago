@props(['name']) {{-- Feature / outcome / partner symbols on a rounded square. --}}
<svg viewBox="0 0 64 64" fill="none" aria-hidden="true" focusable="false" {{ $attributes }}>
    @switch($name)
        @case('personal') <path d="M8 46 Q20 40 28 30 T56 14" stroke="#16A34A" stroke-width="6" stroke-linecap="round"/><circle cx="12" cy="46" r="6" fill="#F59E0B"/><circle cx="56" cy="14" r="6" fill="#F97316"/> @break
        @case('screen') <rect x="10" y="12" width="44" height="32" rx="7" fill="#2563EB"/><path d="M24 52 H40" stroke="#0F172A" stroke-width="5" stroke-linecap="round"/><circle cx="32" cy="28" r="9" fill="#fff"/><path d="M32 28 V21 M32 28 L37 31" stroke="#0F172A" stroke-width="3.5" stroke-linecap="round"/> @break
        @case('parents') <circle cx="22" cy="20" r="8" fill="#F97316"/><path d="M8 50 Q8 32 22 32 Q36 32 36 50Z" fill="#F97316"/><circle cx="46" cy="30" r="6" fill="#F59E0B"/><path d="M36 52 Q36 38 46 38 Q56 38 56 52Z" fill="#F59E0B"/> @break
        @case('teacher') <rect x="8" y="12" width="48" height="32" rx="6" fill="#1D4ED8"/><path d="M16 24h20M16 32h13" stroke="#fff" stroke-width="4" stroke-linecap="round"/><path d="M20 52 L32 44 L44 52" stroke="#1D4ED8" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/> @break
        @case('internet') <path d="M8 26 Q32 4 56 26 M16 35 Q32 20 48 35" stroke="#16A34A" stroke-width="5" stroke-linecap="round"/><circle cx="32" cy="46" r="5" fill="#16A34A"/><path d="M10 54 L54 10" stroke="#F97316" stroke-width="5" stroke-linecap="round" stroke-dasharray="2 9"/> @break
        @case('access') <circle cx="32" cy="14" r="6" fill="#2563EB"/><path d="M14 26 H50 M32 26 V42 M32 42 L22 56 M32 42 L42 56" stroke="#2563EB" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/> @break
        @case('literacy') <path d="M32 18 Q20 10 8 14 V48 Q20 44 32 52 Q44 44 56 48 V14 Q44 10 32 18Z" fill="#16A34A"/><path d="M32 22 V50" stroke="#fff" stroke-width="3"/> @break
        @case('school') <path d="M6 28 L32 10 L58 28Z" fill="#F97316"/><rect x="12" y="28" width="40" height="24" fill="#fff"/><rect x="27" y="36" width="10" height="16" rx="3" fill="#F59E0B"/> @break
        @case('ngo') <circle cx="32" cy="32" r="22" stroke="#2563EB" stroke-width="5"/><path d="M10 32 H54 M32 10 Q20 32 32 54 M32 10 Q44 32 32 54" stroke="#2563EB" stroke-width="3.5"/> @break
        @case('sponsor') <path d="M32 54 C8 38 6 20 20 14 Q28 11 32 20 Q36 11 44 14 C58 20 56 38 32 54Z" fill="#F97316"/> @break
        @case('creator') <path d="M10 54 L16 36 L44 8 L56 20 L28 48Z" fill="#F59E0B"/><path d="M16 36 L28 48 L10 54Z" fill="#0F172A"/> @break
    @endswitch
</svg>
