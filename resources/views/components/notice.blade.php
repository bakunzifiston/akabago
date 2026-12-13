@props(['label' => null, 'tone' => 'sun'])

@php
    $tones = [
        'sun' => 'bg-sun-100 text-ink',
        'brand' => 'bg-brand-50 text-ink',
        'learn' => 'bg-learn-100 text-ink',
    ];
@endphp

<div role="note" {{ $attributes->class([$tones[$tone] ?? $tones['sun'], 'px-4 py-2 text-sm']) }}>
    <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-3 gap-y-1">
        @if ($label)
            <span class="rounded-full bg-ink px-2.5 py-0.5 text-xs font-extrabold uppercase tracking-wide text-white">{{ $label }}</span>
        @endif
        <p>{{ $slot }}</p>
    </div>
</div>
