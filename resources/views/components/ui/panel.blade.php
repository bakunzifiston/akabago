@props(['title', 'icon' => null, 'id' => null, 'tone' => 'brand'])
@php $id ??= 'panel-'.\Illuminate\Support\Str::slug($title); @endphp
<section aria-labelledby="{{ $id }}" {{ $attributes->class(['tone-'.$tone, 'tn-top rounded-card border border-line bg-white shadow-soft']) }}>
    <header class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 px-5 pt-4">
        <h2 id="{{ $id }}" class="flex items-center gap-2.5 text-base font-extrabold">
            @if ($icon)<span class="tn-tint grid size-8 place-items-center rounded-lg"><x-icon :name="$icon" class="size-[1.1rem]" /></span>@endif
            {{ $title }}
        </h2>
        @isset($action)<div class="text-sm">{{ $action }}</div>@endisset
    </header>
    <div class="px-5 pb-5 pt-4">{{ $slot }}</div>
</section>
