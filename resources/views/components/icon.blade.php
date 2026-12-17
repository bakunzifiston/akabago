@props(['name', 'label' => null])
@php
    static $icons = null;
    $icons ??= require resource_path('icons/lucide.php');
    // An unknown name draws a plain circle rather than breaking the page (and is caught by a test).
    $inner = $icons[$name] ?? '<circle cx="12" cy="12" r="9" />';
@endphp
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
     @if ($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" focusable="false" @endif
     {{ $attributes->class('size-5 shrink-0') }}>{!! $inner !!}</svg>
