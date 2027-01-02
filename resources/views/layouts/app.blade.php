@php($locales = config('family.locales'))
<!DOCTYPE html>
<html class="app" lang="{{ app()->getLocale() }}" dir="{{ $locales[app()->getLocale()]['dir'] ?? 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title>{{ isset($title) ? $title.' | ' : '' }}{{ config('family.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="16x16 32x32 48x48">
    <link rel="icon" href="{{ asset('brand/icon.png') }}" type="image/png" sizes="64x64">
    <link rel="apple-touch-icon" href="{{ asset('brand/touch-icon.png') }}">
    <link rel="manifest" href="{{ route('phone.manifest') }}">
    <meta name="theme-color" content="#084f4f" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#073939" media="(prefers-color-scheme: dark)">
    <meta name="apple-mobile-web-app-title" content="{{ config('family.name') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    @if (request()->routeIs('home') && ! request()->query()) <meta name="app-start" content="{{ route('start', absolute: false) }}" @if (auth()->user()?->isMember()) data-member @endif> @endif
    {{-- On a phone the site looks like an app, in the browser and when installed: see "app:" in the views and "On a phone" in resources/css/app.css.
         The installed app starts at its home, and so does a member in the browser of a phone. resources/js/app.js does the same for links. --}}
    <script>
        (() => {
            const start = document.querySelector('meta[name=app-start]');
            const installed = navigator.standalone || matchMedia('(display-mode: standalone)').matches;
            if (start && (installed || ('member' in start.dataset && matchMedia('(max-width: 63.99rem)').matches))) location.replace(start.content);
        })();
    </script>
    <meta name="site-version" content="{{ substr(md5(App\Support\Updates::installed()['version'].Illuminate\Support\Facades\Vite::manifestHash()), 0, 10) }}">
    <meta name="phone-worker" content="{{ route('phone.worker', absolute: false) }}">
    @if (App\Support\Push::on() && auth()->user()?->isMember() && App\Models\Device::here(auth()->user())) <meta name="phone-notes" content="{{ App\Support\Push::key() }}"> @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="flex min-h-screen flex-col">
    <a href="#page" class="sr-only focus:not-sr-only focus:p-3">{{ __('Skip to the page') }}</a>
    <x-teller />
    @php($fresh = auth()->user() ? App\Models\Post::newFor(auth()->user()) : 0)
    @php($waiting = auth()->user()?->requestsWaiting() ?? 0)
    @php($face = auth()->user()?->person ? app(App\Support\Pictures::class)->of(auth()->user()->person) : null)
    <header data-stays="bar" class="sticky top-0 z-30 bg-deep pt-[env(safe-area-inset-top)] text-white" x-data="{ menu: false, waiting: {{ $waiting }} }" @requests-counted.window="waiting = $event.detail.count" @keydown.escape="if (menu) { menu = false; $refs.menu.focus() }" x-on:livewire:navigate.document="menu = false">
        <x-app-bar :title="$title ?? config('family.name')" :$waiting :$face />
        @php($user = auth()->user())
        @php($member = (bool) $user?->isMember())
        @php($now = App\Support\Pages::here(...))
        <div class="mx-auto flex max-w-page items-center gap-x-3 px-4 py-1.5 app:hidden">
            <a href="{{ route('home') }}" class="flex items-center gap-2 font-display text-xl font-bold min-[24rem]:gap-2.5 min-[24rem]:text-2xl whitespace-nowrap [word-spacing:.14em]" lang="en" dir="ltr"><img src="{{ asset('brand/logo-small.webp') }}" alt="" width="48" height="48" class="size-12">{{ config('family.name') }}</a>
            <button type="button" class="ms-auto flex min-h-11 cursor-pointer items-center gap-2 rounded-full border border-white/35 px-4 font-semibold hover:bg-white/10 nav:hidden" x-ref="menu" @click="menu = ! menu" :aria-expanded="menu" aria-expanded="false" aria-controls="menu">
                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path x-show="! menu" d="M4 7h16M4 12h16M4 17h16"/><path x-show="menu" x-cloak d="M6 6l12 12M18 6 6 18"/></svg>{{ __('Menu') }}
                @if ($user?->decides()) <x-count :count="$waiting" /> @endif
            </button>
            {{-- On a narrow screen one list under the bar. On a wide one a row of pages, with the rest in small menus that open. --}}
            <div id="menu" class="menu" :data-open="menu">
                <nav class="menu-pages" aria-label="{{ __('Pages') }}">
                    @if ($member)
                        @php($open = App\Support\Pages::open())
                        @php($first = array_intersect_key($open, array_flip(['tree', 'people', 'related', 'ask'])))
                        @php($groups = array_filter(array_map(fn ($rows) => array_diff_key($rows, $first), App\Support\Pages::groups())))
                        @foreach ($first as $page => $text)
                            <a href="{{ route($page) }}" class="menu-page" @if ($now($page)) aria-current="page" @endif><x-icon :name="$page" />{{ $text }}</a>
                        @endforeach
                        @if ($groups)
                            <x-menu-group name="more" end :wide="count($groups) > 1" :here="(bool) array_filter(array_keys(array_merge(...array_values($groups))), $now)">
                                <x-slot:button class="menu-page">{{ __('More') }} <x-fresh :count="$fresh" /></x-slot:button>
                                @foreach ($groups as $group => $rows)
                                    <div>
                                        <p class="menu-title">{{ $group }}</p>
                                        @foreach ($rows as $page => $text) <a href="{{ route($page) }}" class="menu-row" @if ($now($page)) aria-current="page" @endif><x-icon :name="$page" />{{ $text }}@if ($page === 'news') <x-fresh :count="$fresh" class="ms-auto border-transparent!" /> @endif</a> @endforeach
                                    </div>
                                @endforeach
                            </x-menu-group>
                        @endif
                    @endif
                    @guest
                        @foreach (['login' => ['me', __('Sign in')]] + (config('family.joining') ? ['join' => ['share', __('Ask to join')]] : []) as $page => [$icon, $text])
                            <a href="{{ route($page) }}" class="menu-page" @if (request()->routeIs($page)) aria-current="page" @endif><x-icon :name="$icon" />{{ $text }}</a>
                        @endforeach
                    @endguest
                </nav>
                <div class="menu-tools">
                    @if ($user?->decides())
                        <a href="{{ route('requests') }}" class="menu-tool relative hidden nav:grid" title="{{ __('Requests') }}" @if ($now('requests')) aria-current="page" @endif><span class="sr-only">{{ __('Requests') }}</span><x-icon name="requests" /><x-count :count="$waiting" class="absolute -end-1 -top-0.5" /></a>
                    @endif
                    <x-menu-group name="languages" end>
                        <x-slot:button class="menu-tool" title="{{ __('Language') }}"><x-icon name="site" class="size-5!" /><span class="sr-only">{{ __('Language') }}:</span>{{ $locales[app()->getLocale()]['label'] }}</x-slot:button>
                        <div role="group" aria-label="{{ __('Language') }}">
                            <p class="menu-title nav:hidden">{{ __('Language') }}</p>
                            <div class="max-nav:grid max-nav:grid-cols-3 max-nav:gap-1">
                                @foreach ($locales as $code => $locale)
                                    <form method="post" action="{{ route('language', $code) }}">
                                        @csrf
                                        <button lang="{{ $code }}" dir="{{ $locale['dir'] }}" aria-pressed="{{ app()->getLocale() === $code ? 'true' : 'false' }}" class="menu-row max-nav:justify-center {{ $code === 'ha-Arab' ? 'text-xl leading-none' : 'text-base' }}">{{ $locale['label'] }}</button>
                                    </form>
                                @endforeach
                            </div>
                        </div>
                    </x-menu-group>
                    @if ($member)
                        @php($work = App\Support\Pages::work($user))
                        <x-menu-group name="mine" end :here="(bool) array_filter(['me', 'books', 'how-to', ...array_keys($work)], $now)">
                            <x-slot:button class="menu-tool gap-1! ps-1!" title="{{ __('My page') }}"><x-face :name="$user->shownName()" :picture="$face" class="size-9! text-sm" /><span class="sr-only">{{ __('My page') }}</span></x-slot:button>
                            <p class="max-w-64 truncate px-3 pt-2 font-semibold max-nav:hidden"><bdi>{{ $user->shownName() }}</bdi></p>
                            @if ($work)
                                <div>
                                    <p class="menu-title">{{ __('Your work') }}</p>
                                    @foreach ($work as $page => $text) <a href="{{ route($page) }}" class="menu-row" @if ($now($page)) aria-current="page" @endif><x-icon :name="$page" />{{ $text }}@if ($page === 'requests') <x-count :count="$waiting" class="ms-auto border-transparent!" /> @endif</a> @endforeach
                                </div>
                            @endif
                            <div @class(['border-t border-line pt-1.5 nav:mt-1.5' => $work])>
                                <a href="{{ route('me') }}" class="menu-row" @if ($now('me')) aria-current="page" @endif><x-icon name="me" />{{ __('My page') }}</a>
                                <a href="{{ route('books') }}" class="menu-row" @if ($now('books')) aria-current="page" @endif><x-icon name="books" />{{ __('My family books') }}</a>
                                <a href="{{ route('how-to') }}" class="menu-row" @if ($now('how-to')) aria-current="page" @endif><x-icon name="how-to" />{{ __('How to') }}</a>
                                <button type="button" class="menu-row nav:hidden" x-data="installer" x-show="phone" x-cloak @click="menu = false; $dispatch('install-help')"><x-icon name="share" />{{ __('Install the app') }}</button>
                                <form method="post" action="{{ route('logout') }}">@csrf <button class="menu-row"><x-icon name="leave" class="rtl:-scale-x-100" />{{ __('Sign out') }}</button></form>
                            </div>
                        </x-menu-group>
                    @else
                        <button type="button" class="menu-row nav:hidden" x-data="installer" x-show="phone" x-cloak @click="menu = false; $dispatch('install-help')"><x-icon name="share" />{{ __('Install the app') }}</button>
                        @auth <form method="post" action="{{ route('logout') }}">@csrf <button class="menu-page"><x-icon name="leave" class="rtl:-scale-x-100" />{{ __('Sign out') }}</button></form> @endauth
                    @endif
                </div>
            </div>
        </div>
    </header>
    <x-install />
    @if (auth()->user()?->isMember() && ! request()->routeIs('me')) <livewire:question /> @endif
    <main id="page" tabindex="-1" class="outline-none flex flex-1 flex-col *:w-full">{{ $slot }}</main>
    <footer @class(['bg-deep text-white', 'app:hidden' => $member])>@if (! $member && request()->routeIs('home', 'privacy', 'credits'))<div class="px-4 pt-4 text-ink lg:hidden"><x-languages class="mx-auto max-w-sm" /></div>@endif<div class="mx-auto flex max-w-page flex-wrap items-center justify-between gap-x-8 px-4 py-3 text-sm"><p class="py-2">{{ __('The :family family record. Names and details are for members only.', ['family' => config('family.name')]) }}</p><div class="flex flex-wrap gap-x-6">@if (App\Models\Credit::linkedFor(auth()->user()))<a class="inline-flex min-h-11 items-center underline underline-offset-4" href="{{ route('credits') }}">{{ __('Credits') }}</a>@endif<a class="inline-flex min-h-11 items-center underline underline-offset-4" href="{{ route('privacy') }}">{{ __('Your privacy') }}</a></div></div></footer>
    @if (auth()->user()?->isMember() && ! request()->routeIs('ask')) <x-app-tabs :$fresh /> @endif
    @if (App\Support\Answerer::beside(auth()->user())) @persist('helper') <x-helper /> @endpersist @endif
    @livewireScripts
</body>
</html>
