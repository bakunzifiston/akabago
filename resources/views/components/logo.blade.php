@props(['size' => 'md'])

{{-- Text wordmark. Replace with the official logo file when supplied. --}}
<span {{ $attributes->class([
    'inline-flex items-baseline font-extrabold tracking-tight',
    'text-xl sm:text-2xl' => $size === 'md',
    'text-4xl' => $size === 'lg',
]) }}>
    <span class="text-brand-700">Akaba</span><span class="text-brand-900">GO</span><span aria-hidden="true" class="ml-0.5 inline-block size-2 rounded-full bg-sun-500"></span>
</span>
