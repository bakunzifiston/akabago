@props([
    'title' => null,
    'description' => null,
])

@php
    use App\Support\Locale\LanguageRegistry;
    use App\Support\Locale\LanguageRole;

    $languages = app(LanguageRegistry::class);
    $locales = $languages->codes(LanguageRole::Interface);
    $routeName = request()->route()?->getName() ?? 'home';
    $pageTitle = $title ?? __('site.brand').': '.__('site.tagline');
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    @if ($description)
        <meta name="description" content="{{ $description }}">
    @endif
    <meta name="theme-color" content="#0f7a4d">
    <link rel="canonical" href="{{ route($routeName, ['locale' => app()->getLocale()]) }}">
    @foreach ($locales as $code)
        <link rel="alternate" hreflang="{{ $code }}" href="{{ route($routeName, ['locale' => $code]) }}">
    @endforeach
    <meta property="og:title" content="{{ $pageTitle }}">
    @if ($description)
        <meta property="og:description" content="{{ $description }}">
    @endif
    <meta property="og:type" content="website">
    <meta property="og:locale" content="{{ app()->getLocale() }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full flex flex-col">
    <a href="#main"
       class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-control focus:bg-ink focus:px-4 focus:py-3 focus:font-bold focus:text-white">
        {{ __('site.skip_to_content') }}
    </a>

    <x-notice :label="__('site.status.label')" tone="sun">{{ __('site.status.text') }}</x-notice>

    <x-site-header />

    <main id="main" class="flex-1">
        {{ $slot }}
    </main>

    <x-site-footer />
</body>
</html>
