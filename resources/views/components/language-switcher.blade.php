@php
    use App\Support\Locale\LanguageRegistry;
    use App\Support\Locale\LanguageRole;

    $languages = app(LanguageRegistry::class);
    $routeName = request()->route()?->getName() ?? 'home';
@endphp

{{-- Interface language only. Plain links: works without JavaScript and is crawlable. --}}
<nav aria-label="{{ __('site.language.label') }}" {{ $attributes }}>
    <ul class="flex items-center gap-1 rounded-full bg-brand-50 p-1">
        @foreach ($languages->codes(LanguageRole::Interface) as $code)
            @php $active = $code === app()->getLocale(); @endphp
            <li>
                <a href="{{ route($routeName, ['locale' => $code]) }}"
                   lang="{{ $code }}" hreflang="{{ $code }}"
                   aria-label="{{ $languages->nativeName($code) }}"
                   @if ($active) aria-current="true" @else title="{{ __('site.language.switch_to', ['language' => $languages->nativeName($code)]) }}" @endif
                   @class([
                       'inline-flex min-h-10 items-center rounded-full px-3 text-sm font-extrabold sm:px-3.5',
                       'bg-brand-700 text-white' => $active,
                       'text-brand-900 hover:bg-brand-100' => ! $active,
                   ])>
                    {{-- Compact code on very small screens, full native name from 640px up. --}}
                    <span aria-hidden="true" class="sm:hidden">{{ strtoupper($code) }}</span>
                    <span aria-hidden="true" class="hidden sm:inline">{{ $languages->nativeName($code) }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</nav>
