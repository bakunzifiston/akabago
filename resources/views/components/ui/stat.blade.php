@props(['label', 'value', 'icon' => null, 'tone' => 'brand', 'href' => null, 'hint' => null])
@php $tag = $href ? 'a' : 'div'; @endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['tone-'.$tone, 'tn-top group flex items-center gap-4 rounded-card border border-line bg-white p-4 shadow-soft', 'transition hover:-translate-y-0.5 hover:shadow-lift focus-visible:outline-offset-2' => $href]) }}>
    @if ($icon)<span class="tn-tint grid size-12 shrink-0 place-items-center rounded-2xl"><x-icon :name="$icon" class="size-6" /></span>@endif
    <span class="min-w-0">
        <span class="block text-sm font-bold text-ink-muted">{{ $label }}</span>
        <span class="block text-3xl font-black leading-tight tabular-nums">{{ $value }}</span>
        @if ($hint)<span class="block text-xs text-ink-muted">{{ $hint }}</span>@endif
    </span>
</{{ $tag }}>
