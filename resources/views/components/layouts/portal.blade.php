@props(['title' => null])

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
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? __('site.brand') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-brand-50/50">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-control focus:bg-ink focus:px-4 focus:py-3 focus:font-bold focus:text-white">{{ __('site.skip_to_content') }}</a>

    <header class="border-b border-ink/10 bg-white">
        <x-container class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 py-3">
            <a href="{{ route('portal.dashboard') }}" aria-label="{{ __('site.brand') }}" class="inline-flex min-h-11 items-center"><x-logo /></a>

            <div class="flex flex-wrap items-center gap-2">
                @if ($activeSchoolName)
                    <span class="rounded-full bg-brand-100 px-3 py-1 text-sm font-extrabold text-brand-900">{{ $activeSchoolName }}</span>
                @endif

                <a href="{{ route('notifications') }}" @if (request()->routeIs('notifications')) aria-current="page" @endif
                   class="relative inline-flex min-h-10 items-center rounded-full px-4 text-sm font-extrabold text-ink ring-1 ring-ink/15 hover:bg-brand-50">
                    {{ __('portal.nav.notifications') }}
                    @if (($unreadNotifications ?? 0) > 0)
                        <span class="ml-2 inline-grid min-w-6 place-items-center rounded-full bg-coral-500 px-1.5 text-xs font-black text-ink"><span aria-hidden="true">{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}</span><span class="sr-only">{{ trans_choice('portal.notifications.unread_count', $unreadNotifications, ['count' => $unreadNotifications]) }}</span></span>
                    @endif
                </a>

                <nav aria-label="{{ __('site.language.label') }}" class="flex gap-1">
                    @foreach ($languages->codes(LanguageRole::Interface) as $code)
                        <a href="{{ route('language.switch', $code) }}" lang="{{ $code }}" hreflang="{{ $code }}" aria-label="{{ $languages->nativeName($code) }}"
                           @if ($code === app()->getLocale()) aria-current="true" @endif
                           @class([
                               'inline-flex min-h-10 items-center rounded-full px-3 text-sm font-extrabold',
                               'bg-brand-700 text-white' => $code === app()->getLocale(),
                               'text-brand-900 ring-1 ring-ink/15 hover:bg-brand-50' => $code !== app()->getLocale(),
                           ])><span aria-hidden="true">{{ strtoupper($code) }}</span></a>
                    @endforeach
                </nav>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="inline-flex min-h-10 items-center rounded-full px-4 text-sm font-extrabold text-ink ring-2 ring-inset ring-ink/25 hover:bg-brand-50">{{ __('portal.nav.logout') }}</button>
                </form>
            </div>
        </x-container>

        <nav aria-label="{{ __('portal.nav.label') }}" class="border-t border-ink/5">
            <x-container>
                <ul class="flex flex-wrap gap-1 py-2">
                    <li><a href="{{ route('portal.dashboard') }}" @if (request()->routeIs('portal.dashboard')) aria-current="page" @endif
                           @class(['inline-flex min-h-11 items-center rounded-full px-4 font-bold', 'bg-brand-700 text-white' => request()->routeIs('portal.dashboard'), 'hover:bg-brand-50' => ! request()->routeIs('portal.dashboard')])>{{ __('portal.nav.dashboard') }}</a></li>
                    @foreach ($navigation as $item)
                        <li><a href="{{ route($item['route']) }}" @if (request()->routeIs($item['route'])) aria-current="page" @endif
                               @class(['inline-flex min-h-11 items-center rounded-full px-4 font-bold', 'bg-brand-700 text-white' => request()->routeIs($item['route']), 'hover:bg-brand-50' => ! request()->routeIs($item['route'])])>{{ __($item['label']) }}</a></li>
                    @endforeach
                </ul>
            </x-container>
        </nav>
    </header>

    <main id="main" class="py-8 sm:py-10">
        <x-container>

            {{ $slot }}
        </x-container>
    </main>
</body>
</html>
