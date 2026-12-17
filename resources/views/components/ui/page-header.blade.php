@props(['icon' => null, 'tone' => 'brand'])
{{-- The title row of a page: a coloured icon tile and the h1. The tone class here only colours this row; the page root carries
     its own tone class so cards and forms below pick up the same colour. --}}
<header {{ $attributes->class(['tone-'.$tone, 'mb-6 flex items-center gap-4']) }}>
    @if ($icon)<span class="tn-solid grid size-12 shrink-0 place-items-center rounded-2xl shadow-soft"><x-icon :name="$icon" class="size-6" /></span>@endif
    <h1 class="min-w-0 text-3xl">{{ $slot }}</h1>
</header>
