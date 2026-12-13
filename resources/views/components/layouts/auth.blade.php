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
<body class="min-h-full bg-cream">
    <main id="main" @class(['mx-auto flex min-h-screen w-full flex-col justify-center px-5 py-10', 'max-w-md' => ! $wide, 'max-w-2xl' => $wide])>
        <a href="{{ url('/') }}" class="mb-8 self-center" aria-label="{{ __('site.brand') }}"><x-logo size="lg" /></a>

        <div class="rounded-card bg-white p-6 shadow-soft ring-1 ring-ink/5 sm:p-8">
            @if (session('status'))
                <div role="status" class="mb-5 rounded-control bg-brand-100 p-3 font-bold text-brand-900">{{ session('status') }}</div>
            @endif

            {{ $slot }}
        </div>

        <nav aria-label="{{ __('site.language.label') }}" class="mt-6 flex justify-center gap-2">
            @foreach ($languages->codes(LanguageRole::Interface) as $code)
                <a href="{{ route('language.switch', $code) }}" lang="{{ $code }}" hreflang="{{ $code }}"
                   @if ($code === app()->getLocale()) aria-current="true" @endif
                   @class([
                       'inline-flex min-h-11 items-center rounded-full px-4 text-sm font-extrabold',
                       'bg-brand-700 text-white' => $code === app()->getLocale(),
                       'bg-white text-brand-900 ring-1 ring-ink/10 hover:bg-brand-50' => $code !== app()->getLocale(),
                   ])>{{ $languages->nativeName($code) }}</a>
            @endforeach
        </nav>
    </main>
</body>
</html>
