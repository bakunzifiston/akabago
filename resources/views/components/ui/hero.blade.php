@props(['tone' => 'brand'])
{{-- The coloured welcome banner at the top of a dashboard. The illustration slot is decorative. --}}
<section {{ $attributes->class(['hero hero-'.$tone, 'p-6 sm:p-8']) }}>
    <x-art.footsteps aria-hidden="true" class="pointer-events-none absolute -right-4 -top-4 w-40 rotate-12 opacity-10" />
    <div class="relative z-10 flex flex-wrap items-end justify-between gap-6">
        <div class="min-w-0 max-w-xl">{{ $slot }}</div>
        @isset($art)<div aria-hidden="true" class="relative -mb-6 hidden h-36 w-56 shrink-0 md:block">{{ $art }}</div>@endisset
    </div>
</section>
