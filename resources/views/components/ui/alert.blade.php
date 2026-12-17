@props(['tone' => 'error'])
@php $tones = ['error' => 'border-coral-200 bg-coral-50 text-coral-700', 'info' => 'border-brand-200 bg-brand-50 text-brand-800', 'success' => 'border-grow-200 bg-grow-50 text-grow-800']; @endphp
<div role="{{ $tone === 'error' ? 'alert' : 'status' }}" {{ $attributes->class(['flex items-start gap-3 rounded-card border p-4 text-sm font-bold', $tones[$tone] ?? $tones['error']]) }}>
    <x-icon :name="$tone === 'error' ? 'circle-alert' : ($tone === 'success' ? 'circle-check' : 'info')" class="mt-0.5 size-5" /><div class="min-w-0">{{ $slot }}</div>
</div>
