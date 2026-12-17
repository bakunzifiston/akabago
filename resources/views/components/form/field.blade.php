@props(['label', 'for', 'hint' => null])

<div>
    <label for="{{ $for }}" class="mb-1.5 block text-sm font-extrabold">{{ $label }}</label>
    {{ $slot }}
    @if ($hint)
        <p class="mt-1 text-sm text-ink-muted">{{ $hint }}</p>
    @endif
    @error($for)
        <p class="mt-1 flex items-center gap-1.5 text-sm font-bold text-coral-700" role="alert"><x-icon name="circle-alert" class="size-4 shrink-0" />{{ $message }}</p>
    @enderror
</div>
