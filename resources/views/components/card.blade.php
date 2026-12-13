@props(['accent' => null]) {{-- brand | sun | coral | learn --}}

@php
    $bars = [
        'brand' => 'border-t-brand-500',
        'sun' => 'border-t-sun-500',
        'coral' => 'border-t-coral-500',
        'learn' => 'border-t-learn-500',
    ];
@endphp

<div {{ $attributes->class([
    'rounded-card bg-white p-6 shadow-soft ring-1 ring-ink/5',
    'border-t-8' => $accent,
    $bars[$accent] ?? '' => $accent,
]) }}>
    {{ $slot }}
</div>
