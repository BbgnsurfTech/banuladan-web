@php($locales = config('family.locales'))
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $locales[app()->getLocale()]['dir'] ?? 'ltr' }}">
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
    @if (request()->routeIs('home') && ! request()->query()) <meta name="app-start" content="{{ route('start', absolute: false) }}"> @endif
    {{-- Opened from the picture on a phone's screen, the site looks like an app: see "app:" in the views and "The installed app" in resources/css/app.css. --}}
    <script>
        if (navigator.standalone || matchMedia('(display-mode: standalone)').matches) {
            document.documentElement.classList.add('app');
            const start = document.querySelector('meta[name=app-start]');
            if (start) location.replace(start.content);
        }
    </script>
    <meta name="site-version" content="{{ substr(md5(App\Support\Updates::installed()['version'].Illuminate\Support\Facades\Vite::manifestHash()), 0, 10) }}">
    <meta name="phone-worker" content="{{ route('phone.worker', absolute: false) }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="flex min-h-screen flex-col">
    <a href="#page" class="sr-only focus:not-sr-only focus:p-3">{{ __('Skip to the page') }}</a>
    <x-teller />
    @php($fresh = auth()->user() ? App\Models\Post::newFor(auth()->user()) : 0)
    @php($waiting = auth()->user()?->requestsWaiting() ?? 0)
    <header data-stays="bar" class="sticky top-0 z-30 bg-deep pt-[env(safe-area-inset-top)] text-white" x-data="{ menu: false, waiting: {{ $waiting }} }" @requests-counted.window="waiting = $event.detail.count" @keydown.escape="menu = false" x-on:livewire:navigate.document="menu = false">
        <x-app-bar :title="$title ?? config('family.name')" :$waiting />
        <div class="mx-auto flex max-w-page flex-wrap items-center gap-x-3 px-4 py-1.5 app:hidden">
            <a href="{{ route('home') }}" class="flex items-center gap-2 font-display text-xl font-bold min-[24rem]:gap-2.5 min-[24rem]:text-2xl whitespace-nowrap [word-spacing:.14em]" lang="en" dir="ltr"><img src="{{ asset('brand/logo-small.webp') }}" alt="" width="48" height="48" class="size-12">{{ config('family.name') }}</a>
            <button type="button" class="ms-auto flex min-h-11 cursor-pointer items-center gap-2 rounded-lg px-2 font-semibold hover:bg-white/10 nav:hidden" @click="menu = ! menu" :aria-expanded="menu" aria-controls="menu">
                <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>{{ __('Menu') }}
                @if (auth()->user()?->decides()) <x-count :count="$waiting" /> @endif
            </button>
            <div id="menu" class="hidden w-full flex-col gap-1 pb-3 nav:ms-auto nav:flex nav:w-auto nav:flex-row nav:items-center nav:pb-0 max-nav:data-[open=true]:flex" :data-open="menu">
                <nav class="flex flex-col nav:flex-row nav:items-center" aria-label="{{ __('Pages') }}">
                    @php($here = 'relative flex min-h-11 items-center rounded-lg px-3 whitespace-nowrap hover:bg-white/10 aria-[current=page]:bg-white aria-[current=page]:text-[#084f4f] nav:px-1.5')
                    @if (auth()->user()?->isMember())
                        @php($open = App\Support\Pages::open())
                        @php($first = array_intersect_key($open, array_flip(['tree', 'people', 'related', 'ask'])))
                        @php($pages = $first + ['more' => array_diff_key($open, $first) + App\Support\Pages::forDeciders(auth()->user())]
                            + (auth()->user()->decides() ? ['requests' => __('Requests')] : []) + (auth()->user()->isAdmin() ? ['admin.overview' => __('Administration')] : []) + ['how-to' => __('How to')])
                        @php($now = App\Support\Pages::here(...))
                        @foreach ($pages as $page => $text)
                            @if (is_array($text))
                                <x-menu-group name="more" :text="__('More')" :count="$fresh" :$here :open="(bool) array_filter(array_keys($text), $now)">
                                    @foreach ($text as $inner => $name) <a href="{{ route($inner) }}" class="{{ $here }} nav:px-3!" @if ($now($inner)) aria-current="page" @endif>{{ $name }}@if ($inner === 'news') <x-fresh :count="$fresh" class="ms-2" /> @endif</a> @endforeach
                                </x-menu-group>
                                @continue
                            @endif
                            <a href="{{ route($page) }}" class="{{ $here }}" @if ($now($page)) aria-current="page" @endif>@if ($page === 'how-to')<span class="nav:sr-only">{{ $text }}</span><span class="hidden size-7 items-center justify-center rounded-full border-2 border-current font-bold nav:flex" title="{{ $text }}" aria-hidden="true">?</span>@else{{ $text }}@endif @if ($page === 'requests')<x-count :count="$waiting" class="ms-2 nav:absolute nav:-end-1.5 nav:-top-1 nav:ms-0" />@endif</a>
                        @endforeach
                    @endif
                    @guest
                        @foreach (['login' => __('Sign in')] + (config('family.joining') ? ['join' => __('Ask to join')] : []) as $page => $text)
                            <a href="{{ route($page) }}" class="{{ $here }}" @if (request()->routeIs($page)) aria-current="page" @endif>{{ $text }}</a>
                        @endforeach
                    @endguest
                    @auth
                        @if (auth()->user()->isMember())
                            <x-menu-group name="mine" :text="__('My page')" :$here :open="request()->routeIs('me')">
                                <a href="{{ route('me') }}" class="{{ $here }} nav:px-3!" @if (request()->routeIs('me')) aria-current="page" @endif>{{ __('My page') }}</a>
                            <form method="post" action="{{ route('logout') }}">
                                @csrf
                                <button class="{{ $here }} w-full cursor-pointer nav:px-3!">{{ __('Sign out') }}</button>
                            </form>
                            </x-menu-group>
                        @else
                            <form method="post" action="{{ route('logout') }}">
                                @csrf
                                <button class="{{ $here }} w-full cursor-pointer">{{ __('Sign out') }}</button>
                            </form>
                        @endif
                    @endauth
                    <button type="button" class="{{ $here }} w-full cursor-pointer nav:hidden" x-data="installer" x-show="phone" x-cloak @click="menu = false; $dispatch('install-help')">{{ __('Install the app') }}</button>
                </nav>
                <div class="flex gap-0.5 border-t border-white/25 pt-2 nav:ms-2 nav:border-0 nav:pt-0" role="group" aria-label="{{ __('Language') }}">
                    @foreach ($locales as $code => $locale)
                        <form method="post" action="{{ route('language', $code) }}">
                            @csrf
                            <button lang="{{ $code }}" dir="{{ $locale['dir'] }}" aria-pressed="{{ app()->getLocale() === $code ? 'true' : 'false' }}"
                                @class(['min-h-11 cursor-pointer rounded-lg px-2.5', 'text-base' => $code !== 'ha-Arab', 'text-xl leading-none' => $code === 'ha-Arab', 'bg-[#d98a5f] font-semibold text-[#2a1207]' => app()->getLocale() === $code])>{{ $locale['label'] }}</button>
                        </form>
                    @endforeach
                </div>
            </div>
        </div>
    </header>
    <x-install />
    @if (auth()->user()?->isMember() && ! request()->routeIs('me')) <livewire:question /> @endif
    <main id="page" tabindex="-1" class="outline-none flex flex-1 flex-col *:w-full">{{ $slot }}</main>
    <footer class="bg-deep text-white app:hidden"><div class="mx-auto flex max-w-page flex-wrap items-center justify-between gap-x-8 px-4 py-3 text-sm"><p class="py-2">{{ __('The :family family record. Names and details are for members only.', ['family' => config('family.name')]) }}</p><div class="flex flex-wrap gap-x-6">@if (App\Models\Credit::linkedFor(auth()->user()))<a class="inline-flex min-h-11 items-center underline underline-offset-4" href="{{ route('credits') }}">{{ __('Credits') }}</a>@endif<a class="inline-flex min-h-11 items-center underline underline-offset-4" href="{{ route('privacy') }}">{{ __('Your privacy') }}</a></div></div></footer>
    @if (auth()->user()?->isMember() && ! request()->routeIs('ask')) <x-app-tabs :$fresh /> @endif
    @livewireScripts
</body>
</html>
