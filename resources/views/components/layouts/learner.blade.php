@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? __('site.brand') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-full bg-cream">
    <header class="flex items-center justify-between gap-3 px-5 py-4">
        <a href="{{ route('learn.home') }}" aria-label="{{ __('site.brand') }}"><x-logo size="lg" /></a>
        {{-- Grown-ups only: needs the PIN. Deliberately small and plain. --}}
        <a href="{{ route('learn.exit') }}" class="inline-flex min-h-11 items-center rounded-full px-4 text-sm font-bold text-ink-muted ring-1 ring-ink/20 hover:bg-white">{{ __('activities.learner.grownups') }}</a>
    </header>

    <main id="main" class="px-5 pb-16">
        {{ $slot }}
    </main>
</body>
</html>
