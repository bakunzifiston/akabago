@props(['label', 'for', 'hint' => null])

<div>
    <label for="{{ $for }}" class="mb-1 block font-bold">{{ $label }}</label>
    {{ $slot }}
    @if ($hint)
        <p class="mt-1 text-sm text-ink-muted">{{ $hint }}</p>
    @endif
    @error($for)
        <p class="mt-1 text-sm font-bold text-coral-700" role="alert">{{ $message }}</p>
    @enderror
</div>
