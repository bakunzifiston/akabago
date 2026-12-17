@props(['title' => null, 'wide' => false])

@php
    use App\Support\Locale\LanguageRegistry;
    use App\Support\Locale\LanguageRole;

    $languages = app(LanguageRegistry::class);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? __('site.brand') }}: {{ __('site.brand') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-white text-ink">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-control focus:bg-ink focus:px-4 focus:py-3 focus:font-bold focus:text-white">{{ __('site.skip_to_content') }}</a>

    <div class="grid min-h-screen grid-cols-[minmax(0,1fr)] lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)]">
        {{-- Form side --}}
        <div class="flex min-h-screen min-w-0 flex-col px-5 py-6 sm:px-10">
            <header class="flex items-center justify-between gap-2">
                <a href="{{ url('/') }}" class="inline-flex min-h-11 min-w-0 items-center gap-2 rounded-control" aria-label="{{ __('site.brand') }}"><x-art.footsteps class="size-7 shrink-0 text-grow-500 sm:size-8" /><x-logo size="lg" class="!text-3xl" /></a>
                <nav aria-label="{{ __('site.language.label') }}" class="flex gap-1 rounded-full bg-surface p-1">
                    @foreach ($languages->codes(LanguageRole::Interface) as $code)
                        <a href="{{ route('language.switch', $code) }}" lang="{{ $code }}" hreflang="{{ $code }}" aria-label="{{ $languages->nativeName($code) }}" @if ($code === app()->getLocale()) aria-current="true" @endif
                           @class(['inline-flex min-h-10 items-center rounded-full px-3 text-sm font-extrabold sm:px-3.5', 'bg-white text-brand-700 shadow-soft' => $code === app()->getLocale(), 'text-ink-muted hover:text-ink' => $code !== app()->getLocale()])><span aria-hidden="true" class="sm:hidden">{{ strtoupper($code) }}</span><span class="hidden sm:inline">{{ $languages->nativeName($code) }}</span></a>
                    @endforeach
                </nav>
            </header>

            <main id="main" class="mx-auto flex w-full flex-1 flex-col justify-center py-10 {{ $wide ? 'max-w-2xl' : 'max-w-md' }}">
                @if (session('status'))
                    <div role="status" class="mb-6 flex items-start gap-3 rounded-card border border-grow-200 bg-grow-50 p-4 font-bold text-grow-800"><x-icon name="circle-check" class="mt-0.5 size-5 shrink-0" />{{ session('status') }}</div>
                @endif

                {{ $slot }}
            </main>

            <footer class="text-center text-sm text-ink-muted">{{ __('site.footer.rights', ['year' => now()->year]) }}</footer>
        </div>

        {{-- Visual side: decorative, hidden on phones and tablets --}}
        <aside aria-hidden="true" class="relative hidden overflow-hidden bg-gradient-to-br from-brand-600 via-brand-700 to-brand-900 p-12 text-white lg:flex lg:flex-col lg:justify-between">
            <x-art.footsteps class="absolute -right-6 top-10 w-64 -rotate-12 text-white/5" />
            <x-art.star class="absolute left-12 top-16 w-10 motion-safe:animate-wiggle" />
            <x-art.star class="absolute right-24 top-40 w-7 motion-safe:animate-wiggle" />
            <x-art.cloud class="absolute right-12 top-[46%] w-28 opacity-90 motion-safe:animate-float-slow" />
            <x-art.sun class="absolute right-16 top-14 w-24 motion-safe:animate-float-slow" />

            <div class="relative z-10 max-w-md pt-24">
                <p class="text-4xl font-black leading-tight">{{ __('site.tagline') }}</p>
                <p class="mt-4 text-lg text-brand-100">{{ __('site.footer.promise') }}</p>
            </div>

            <div class="relative z-10">
                <div class="relative mx-auto h-72 w-full max-w-md">
                    <div class="absolute inset-x-6 bottom-0 h-40 rounded-t-[3rem] bg-white/10"></div>
                    <x-art.friend pose="hold" class="absolute bottom-0 left-[6%] w-[34%] motion-safe:animate-float-slow" />
                    <x-art.kanyana pose="wave" class="absolute bottom-0 left-[36%] w-[38%] motion-safe:animate-float" />
                    <x-art.blocks class="absolute bottom-0 right-[2%] w-[26%]" />
                </div>
                <ul class="mt-6 flex flex-wrap gap-2">
                    @foreach ([['baby', 'home.partners.children.title'], ['heart-handshake', 'home.partners.parents.title'], ['graduation-cap', 'home.partners.teachers.title']] as [$icon, $key])
                        <li class="inline-flex items-center gap-2 rounded-full bg-white/15 px-4 py-2 text-sm font-extrabold backdrop-blur"><x-icon :name="$icon" class="size-4" />{{ __($key) }}</li>
                    @endforeach
                </ul>
            </div>
        </aside>
    </div>
</body>
</html>
