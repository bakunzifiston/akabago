@props(['loading' => null, 'variant' => 'primary'])
{{-- A submit button that shows it is working. Put data-loading-form on the <form>; app.js does the rest. --}}
<x-button type="submit" :variant="$variant" data-loading-text="{{ $loading ?? __('auth.working') }}" {{ $attributes->class('w-full') }}>
    <x-icon name="loader-circle" data-spinner class="size-5" /><span data-label>{{ $slot }}</span>
</x-button>
