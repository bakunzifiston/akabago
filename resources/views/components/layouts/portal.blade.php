@props(['title' => null])

@php
    use App\Support\Locale\LanguageRegistry;
    use App\Support\Locale\LanguageRole;
    use Illuminate\Support\Facades\Vite;

    $languages = app(LanguageRegistry::class);
    $user = auth()->user();
    $roleTones = ['brand' => 'bg-brand-100 text-brand-800', 'magic' => 'bg-magic-100 text-magic-700', 'learn' => 'bg-learn-100 text-learn-800', 'sun' => 'bg-sun-100 text-sun-700', 'coral' => 'bg-coral-100 text-coral-700', 'grow' => 'bg-grow-100 text-grow-700'];
    $roleTone = $roleTones[$roleBadge['tone'] ?? 'brand'] ?? $roleTones['brand'];
    $isActive = fn (array $item): bool => request()->routeIs(...$item['match']);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? __('site.brand') }}</title>
    {{-- Applies the saved sidebar state before first paint, so the page does not jump. Allowed by the policy through its nonce. --}}
    <script nonce="{{ Vite::cspNonce() }}">try{if(localStorage.getItem('akabago.sidebar')==='collapsed'){document.documentElement.dataset.sidebar='collapsed'}}catch(e){}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-surface text-ink">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-control focus:bg-ink focus:px-4 focus:py-3 focus:font-bold focus:text-white">{{ __('site.skip_to_content') }}</a>

    <div class="app-shell">
        <div data-drawer-backdrop class="app-backdrop" hidden></div>

        {{-- Sidebar: a drawer on phones and tablets, a collapsible column from 1024px. --}}
        <aside id="app-sidebar" data-sidebar class="app-sidebar" aria-label="{{ __('portal.shell.main_nav') }}">
            <div class="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-white/10 px-4">
                <a href="{{ route('portal.dashboard') }}" class="flex min-h-11 items-center gap-2 rounded-control" aria-label="{{ __('site.brand') }}">
                    <x-art.footsteps class="size-7 text-grow-400" /><x-logo class="sb-label [&>span:nth-child(1)]:text-brand-200 [&>span:nth-child(2)]:text-white" />
                </a>
                <button type="button" data-sidebar-close class="grid size-11 place-items-center rounded-control text-brand-200 hover:bg-white/10 lg:hidden" aria-label="{{ __('portal.shell.close_menu') }}"><x-icon name="x" /></button>
            </div>

            <div class="sb-label px-4 pt-4">
                <div class="tone-{{ $roleBadge['tone'] ?? 'brand' }} rounded-card bg-white/10 p-3 ring-1 ring-white/10">
                    <span class="tn-solid inline-flex items-center rounded-full px-3 py-1 text-xs font-extrabold">{{ $roleBadge['label'] ?? '' }}</span>
                    @if ($activeSchoolName)<p class="mt-2 flex items-center gap-2 text-sm font-bold text-brand-100"><x-icon name="school" class="size-4 shrink-0" /><span class="truncate">{{ $activeSchoolName }}</span></p>@endif
                </div>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-4" aria-label="{{ __('portal.shell.main_nav') }}">
                @foreach ($navGroups as $group)
                    <div class="mb-5">
                        @if ($group['key'] !== 'home')<p class="sb-label mb-1 px-2 text-xs font-extrabold uppercase tracking-wider text-brand-300">{{ $group['label'] }}</p>@else<span class="sr-only">{{ $group['label'] }}</span>@endif
                        <ul class="space-y-1">
                            @foreach ($group['items'] as $item)
                                @php $active = $isActive($item); @endphp
                                <li>
                                    <a href="{{ route($item['route']) }}" title="{{ $item['label'] }}" @if ($active) aria-current="page" @endif
                                       @class(['nav-item', 'tone-'.$item['tone'], 'nav-item-active' => $active])>
                                        <span class="nav-icon"><x-icon :name="$item['icon']" class="size-[1.15rem]" /></span>
                                        <span class="sb-label truncate">{{ $item['label'] }}</span>
                                        @if ($item['route'] === 'notifications' && ($unreadNotifications ?? 0) > 0)<span class="sb-label ml-auto rounded-full bg-sun-500 px-2 text-xs font-black text-ink" aria-hidden="true">{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}</span>@endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>

            <div class="border-t border-white/10 p-3 lg:hidden">
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button type="submit" class="nav-item tone-coral w-full"><span class="nav-icon"><x-icon name="log-out" class="size-[1.15rem]" /></span><span>{{ __('portal.nav.logout') }}</span></button>
                </form>
            </div>
        </aside>

        <div class="app-main">
            <header class="sticky top-0 z-30 border-b border-line bg-white/90 backdrop-blur">
                <div class="flex h-16 items-center gap-2 px-4 sm:gap-3 sm:px-6">
                    <button type="button" data-sidebar-open class="grid size-11 shrink-0 place-items-center rounded-control text-ink hover:bg-surface lg:hidden" aria-controls="app-sidebar" aria-expanded="false" aria-label="{{ __('portal.shell.open_menu') }}"><x-icon name="menu" /></button>
                    <button type="button" data-sidebar-collapse class="hidden size-11 shrink-0 place-items-center rounded-control text-ink-muted hover:bg-surface lg:grid" aria-controls="app-sidebar" aria-label="{{ __('portal.shell.collapse') }}" data-label-collapse="{{ __('portal.shell.collapse') }}" data-label-expand="{{ __('portal.shell.expand') }}"><x-icon name="chevrons-left" class="collapse-icon" /></button>

                    <nav aria-label="{{ __('portal.shell.breadcrumb') }}" class="min-w-0 flex-1">
                        <ol class="flex items-center gap-1.5 truncate text-sm">
                            @if ($title && ! request()->routeIs('portal.dashboard'))
                                <li class="hidden sm:block"><a href="{{ route('portal.dashboard') }}" class="font-bold text-ink-muted hover:text-ink">{{ __('portal.shell.home') }}</a></li>
                                <li class="hidden text-ink-muted sm:block" aria-hidden="true"><x-icon name="chevron-right" class="size-4" /></li>
                                <li class="truncate font-extrabold" aria-current="page">{{ $title }}</li>
                            @else
                                <li class="truncate font-extrabold" aria-current="page">{{ __('portal.shell.home') }}</li>
                            @endif
                        </ol>
                    </nav>

                    <div class="flex shrink-0 items-center gap-1 sm:gap-2">
                        <a href="{{ route('notifications') }}" class="relative grid size-11 place-items-center rounded-control text-ink-muted hover:bg-surface hover:text-ink" @if (request()->routeIs('notifications')) aria-current="page" @endif>
                            <x-icon name="bell" />
                            <span class="sr-only">{{ __('portal.nav.notifications') }}@if (($unreadNotifications ?? 0) > 0), {{ trans_choice('portal.notifications.unread_count', $unreadNotifications, ['count' => $unreadNotifications]) }}@endif</span>
                            @if (($unreadNotifications ?? 0) > 0)<span aria-hidden="true" class="absolute right-1.5 top-1.5 grid min-w-5 place-items-center rounded-full bg-coral-500 px-1 text-[0.7rem] font-black leading-5 text-ink">{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}</span>@endif
                        </a>

                        <nav aria-label="{{ __('site.language.label') }}" class="hidden gap-1 rounded-full bg-surface p-1 sm:flex">
                            @foreach ($languages->codes(LanguageRole::Interface) as $code)
                                <a href="{{ route('language.switch', $code) }}" lang="{{ $code }}" hreflang="{{ $code }}" aria-label="{{ $languages->nativeName($code) }}" @if ($code === app()->getLocale()) aria-current="true" @endif
                                   @class(['inline-flex min-h-9 items-center rounded-full px-3 text-xs font-extrabold', 'bg-white text-brand-700 shadow-soft' => $code === app()->getLocale(), 'text-ink-muted hover:text-ink' => $code !== app()->getLocale()])><span aria-hidden="true">{{ strtoupper($code) }}</span></a>
                            @endforeach
                        </nav>

                        @if ($user)
                            <details class="user-menu relative">
                                <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-full py-1 pl-1 pr-2 hover:bg-surface sm:pr-3" aria-label="{{ __('portal.shell.user_menu') }}">
                                    <x-ui.avatar :name="$user->name" />
                                    <span class="hidden max-w-36 truncate text-sm font-extrabold md:block">{{ $user->name }}</span>
                                    <x-icon name="chevron-down" class="size-4 text-ink-muted" />
                                </summary>
                                <div class="absolute right-0 z-40 mt-2 w-72 rounded-card border border-line bg-white p-2 shadow-lift">
                                    <div class="px-3 py-2"><p class="text-xs font-bold text-ink-muted">{{ __('portal.shell.signed_in_as') }}</p><p class="truncate font-extrabold">{{ $user->name }}</p><p class="truncate text-sm text-ink-muted">{{ $user->email }}</p>
                                        <span class="mt-2 inline-flex rounded-full px-2.5 py-0.5 text-xs font-extrabold {{ $roleTone }}">{{ $roleBadge['label'] ?? '' }}</span></div>
                                    <hr class="my-1 border-line">
                                    <a href="{{ route('account') }}" class="menu-item"><x-icon name="user-round" />{{ __('portal.nav.account') }}</a>
                                    <a href="{{ route('security') }}" class="menu-item"><x-icon name="shield-check" />{{ __('portal.nav.security') }}</a>
                                    <div class="flex gap-1 px-1 py-1 sm:hidden">
                                        @foreach ($languages->codes(LanguageRole::Interface) as $code)
                                            <a href="{{ route('language.switch', $code) }}" lang="{{ $code }}" hreflang="{{ $code }}" @class(['inline-flex min-h-11 flex-1 items-center justify-center rounded-control text-sm font-extrabold', 'bg-brand-600 text-white' => $code === app()->getLocale(), 'bg-surface' => $code !== app()->getLocale()])>{{ $languages->nativeName($code) }}</a>
                                        @endforeach
                                    </div>
                                    <hr class="my-1 border-line">
                                    <form method="POST" action="{{ route('logout') }}">@csrf
                                        <button type="submit" class="menu-item w-full text-coral-700"><x-icon name="log-out" />{{ __('portal.nav.logout') }}</button>
                                    </form>
                                </div>
                            </details>
                        @endif
                    </div>
                </div>
            </header>

            <main id="main" class="px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <div class="mx-auto max-w-6xl">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>
</body>
</html>
