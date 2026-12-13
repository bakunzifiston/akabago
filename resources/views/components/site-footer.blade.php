<footer class="bg-brand-950 text-white">
    <x-container class="grid gap-10 py-14 md:grid-cols-3">
        <div>
            <x-logo size="lg" class="[&>span:nth-child(1)]:text-brand-300 [&>span:nth-child(2)]:text-white" />
            <p class="mt-4 max-w-xs text-brand-100">{{ __('site.tagline') }}</p>
        </div>

        <div>
            <h2 class="text-base font-extrabold text-white">{{ __('site.brand') }}</h2>
            <p class="mt-3 max-w-sm text-brand-100">{{ __('site.footer.promise') }}</p>
        </div>

        <div>
            <h2 class="text-base font-extrabold text-white">{{ __('site.footer.safety_title') }}</h2>
            <p class="mt-3 max-w-sm text-brand-100">{{ __('site.footer.safety_text') }}</p>
        </div>
    </x-container>

    <div class="border-t border-white/10">
        <x-container class="flex flex-wrap items-center justify-between gap-3 py-5 text-sm text-brand-100">
            <p>{{ __('site.footer.rights', ['year' => now()->year]) }}</p>
            <x-language-switcher />
        </x-container>
    </div>
</footer>
