@props(['icon' => null, 'title' => null])
<div {{ $attributes->class('py-6 text-center') }}>
    @if ($icon)<x-icon :name="$icon" class="mx-auto size-6 text-ink-muted" />@endif
    @if ($title)<p class="mt-2 font-extrabold">{{ $title }}</p>@endif
    <p @class(['mx-auto max-w-md text-sm text-ink-muted', 'mt-2' => $icon || $title])>{{ $slot }}</p>
</div>
