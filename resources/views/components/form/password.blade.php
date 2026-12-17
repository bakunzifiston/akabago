@props(['id', 'name' => null, 'autocomplete' => 'current-password', 'invalid' => false, 'describedby' => null])
{{-- Password field with a show/hide button. Works without JavaScript too (the field is simply a password field). --}}
<div class="relative">
    <input id="{{ $id }}" name="{{ $name ?? $id }}" type="password" autocomplete="{{ $autocomplete }}"
           @if ($invalid) aria-invalid="true" @endif @if ($describedby) aria-describedby="{{ $describedby }}" @endif
           {{ $attributes->merge(['class' => 'block min-h-12 w-full rounded-control border-0 bg-white py-2 pl-4 pr-14 text-base text-ink ring-2 ring-inset ring-ink/25 placeholder:text-ink-muted focus:ring-learn-700 aria-[invalid=true]:ring-coral-500']) }}>
    <button type="button" data-toggle-password="{{ $id }}" aria-pressed="false" aria-label="{{ __('auth.show_password') }}"
            data-label-show="{{ __('auth.show_password') }}" data-label-hide="{{ __('auth.hide_password') }}"
            class="absolute inset-y-0 right-0 grid w-12 place-items-center rounded-r-control text-ink-muted hover:text-ink">
        <x-icon name="eye" data-icon-show /><x-icon name="eye-off" data-icon-hide class="hidden" />
    </button>
</div>
