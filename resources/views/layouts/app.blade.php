@php($locales = config('family.locales'))
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $locales[app()->getLocale()]['dir'] ?? 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ isset($title) ? $title.' | ' : '' }}{{ config('family.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="16x16 32x32 48x48">
    <link rel="icon" href="{{ asset('brand/icon.png') }}" type="image/png" sizes="64x64">
    <link rel="apple-touch-icon" href="{{ asset('brand/touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="flex min-h-screen flex-col">
    <a href="#page" class="sr-only focus:not-sr-only focus:p-3">{{ __('Skip to the page') }}</a>
    <header class="bg-deep text-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-5 gap-y-1 px-4 py-2">
            <a href="{{ route('home') }}" class="-order-2 flex items-center gap-3 font-display text-2xl font-bold" lang="en" dir="ltr"><img src="{{ asset('brand/logo-small.webp') }}" alt="" width="52" height="52" class="size-13">{{ config('family.name') }}</a>
            <div @class(['ms-auto flex gap-1', 'md:ms-0' => ! auth()->check()]) role="group" aria-label="{{ __('Language') }}">
                @foreach ($locales as $code => $locale)
                    <form method="post" action="{{ route('language', $code) }}">
                        @csrf
                        <button lang="{{ $code }}" dir="{{ $locale['dir'] }}" aria-pressed="{{ app()->getLocale() === $code ? 'true' : 'false' }}"
                            @class(['min-h-11 cursor-pointer rounded-lg px-2.5', 'text-base' => $code !== 'ha-Arab', 'text-xl' => $code === 'ha-Arab', 'bg-[#d98a5f] font-semibold text-[#2a1207]' => app()->getLocale() === $code])>{{ $locale['label'] }}</button>
                    </form>
                @endforeach
            </div>
            <nav @class(['flex flex-1 basis-full flex-wrap items-center gap-x-1 -mx-3', 'md:mx-0 md:-order-1 md:ms-auto md:basis-auto md:flex-none' => ! auth()->check()]) aria-label="{{ __('Pages') }}">
                @php($here = 'flex min-h-11 items-center rounded-lg px-3 hover:bg-white/10 aria-[current=page]:bg-white aria-[current=page]:font-semibold aria-[current=page]:text-[#084f4f]')
                @if (auth()->user()?->isMember())
                    @php($pages = ['tree' => __('Family tree'), 'people' => __('Names'), 'related' => __('How are we related?'), 'me' => __('My page')]
                        + (auth()->user()->decides() ? ['requests' => __('Requests')] : []) + (auth()->user()->isAdmin() ? ['access' => __('Who does what')] : []))
                    @foreach ($pages as $page => $text)
                        <a href="{{ route($page) }}" class="{{ $here }}" @if (request()->routeIs($page)) aria-current="page" @endif>{{ $text }}</a>
                    @endforeach
                @endif
                @auth
                    <form method="post" action="{{ route('logout') }}" class="ms-auto">
                        @csrf
                        <button class="min-h-11 cursor-pointer rounded-lg px-3 hover:bg-white/10">{{ __('Sign out') }}</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="{{ $here }}">{{ __('Sign in') }}</a>
                    <a href="{{ route('join') }}" class="{{ $here }}">{{ __('Ask to join') }}</a>
                @endauth
            </nav>
        </div>
    </header>
    <main id="page" class="flex-1">{{ $slot }}</main>
    @livewireScripts
</body>
</html>
