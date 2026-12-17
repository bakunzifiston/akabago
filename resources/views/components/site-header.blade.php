@php
    $home = route('home');
    $links = [
        'meaning' => __('site.nav.meaning'),
        'story' => __('site.nav.story'),
        'how' => __('site.nav.how'),
        'kit' => __('site.nav.kit'),
        'why' => __('site.nav.why'),
        'join' => __('site.nav.join'),
    ];
@endphp

<header data-site-header class="sticky top-0 z-40 border-b border-ink/5 bg-white/95 backdrop-blur motion-safe:transition-shadow">
    <x-container class="flex !max-w-7xl items-center justify-between gap-2 py-3 sm:gap-4">
        <a href="{{ $home }}" class="inline-flex min-h-11 items-center gap-2 rounded-control" aria-label="{{ __('site.brand') }}">
            <x-art.footsteps class="size-7 text-grow-500 motion-safe:animate-wiggle" />
            <x-logo />
        </a>

        {{-- Wide screens: inline links --}}
        <nav aria-label="{{ __('site.nav.label') }}" class="hidden xl:block">
            <ul class="flex items-center gap-1">
                @foreach ($links as $anchor => $label)
                    <li>
                        <a href="{{ $home }}#{{ $anchor }}"
                           class="inline-flex min-h-11 items-center whitespace-nowrap rounded-full px-2.5 text-sm font-bold text-ink hover:bg-brand-50">{{ $label }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="flex items-center gap-2 sm:gap-3">
            <x-language-switcher />
            <x-button href="{{ $home }}#join" variant="accent" class="press max-sm:!hidden !min-h-11 whitespace-nowrap !px-5 !py-2 text-sm">{{ __('site.nav.cta') }}</x-button>

            {{-- Small screens: menu works without JavaScript (<details>) --}}
            <details class="nav-menu relative xl:hidden">
                <summary class="inline-flex min-h-11 cursor-pointer items-center rounded-full px-3.5 text-sm font-extrabold text-brand-900 ring-2 ring-inset ring-brand-700">
                    {{ __('site.nav.menu') }}
                </summary>
                <nav aria-label="{{ __('site.nav.label') }}"
                     class="absolute right-0 mt-2 w-64 rounded-card bg-white p-2 shadow-soft ring-1 ring-ink/10">
                    <ul>
                        @foreach ($links as $anchor => $label)
                            <li>
                                <a href="{{ $home }}#{{ $anchor }}"
                                   class="flex min-h-12 items-center rounded-control px-4 font-bold hover:bg-brand-50">{{ $label }}</a>
                            </li>
                        @endforeach
                    </ul>
                    <x-button href="{{ $home }}#join" variant="accent" class="press mt-2 w-full">{{ __('site.nav.cta') }}</x-button>
                </nav>
            </details>
        </div>
    </x-container>
</header>
