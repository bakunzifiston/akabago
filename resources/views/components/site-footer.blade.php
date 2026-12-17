@php
    $home = route('home');
    $links = ['meaning', 'story', 'how', 'kit', 'why', 'join'];
@endphp
<footer class="relative mt-auto overflow-hidden bg-brand-950 text-white">
    <x-art.footsteps aria-hidden="true" class="pointer-events-none absolute -right-6 top-6 w-56 -rotate-12 text-white/5" />
    <x-container class="relative grid gap-10 py-14 md:grid-cols-[1.4fr_1fr_1.4fr]">
        <div>
            <div class="flex items-center gap-3">
                <x-art.kanyana pose="wave" class="h-20 w-auto shrink-0" />
                <x-logo size="lg" class="[&>span:nth-child(1)]:text-brand-300 [&>span:nth-child(2)]:text-white" />
            </div>
            <p class="mt-4 max-w-xs text-lg font-extrabold text-sun-300">{{ __('site.tagline') }}</p>
            <p class="mt-3 max-w-sm text-brand-100">{{ __('site.footer.promise') }}</p>
        </div>

        <nav aria-label="{{ __('site.footer.explore') }}">
            <h2 class="text-base font-extrabold text-white">{{ __('site.footer.explore') }}</h2>
            <ul class="mt-3 grid gap-1">
                @foreach ($links as $anchor)
                    <li><a href="{{ $home }}#{{ $anchor }}" class="inline-flex min-h-10 items-center text-brand-100 hover:text-white hover:underline">{{ __('site.nav.'.$anchor) }}</a></li>
                @endforeach
            </ul>
        </nav>

        <div class="rounded-card bg-white/5 p-5 ring-1 ring-white/10">
            <h2 class="flex items-center gap-2 text-base font-extrabold text-white">
                <svg viewBox="0 0 24 24" aria-hidden="true" class="size-5 text-sun-300"><path fill="currentColor" d="M12 2 4 5v6c0 5 3.4 9.3 8 11 4.6-1.7 8-6 8-11V5z"/></svg>
                {{ __('site.footer.safety_title') }}
            </h2>
            <p class="mt-3 text-brand-100">{{ __('site.footer.safety_text') }}</p>
        </div>
    </x-container>

    <div class="relative border-t border-white/10">
        <x-container class="flex flex-wrap items-center justify-between gap-3 py-5 text-sm text-brand-100">
            <p>{{ __('site.footer.rights', ['year' => now()->year]) }}</p>
            <x-language-switcher />
        </x-container>
    </div>
</footer>
