@php($locales = config('family.locales'))
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $locales[app()->getLocale()]['dir'] ?? 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ isset($title) ? $title.' | ' : '' }}{{ config('family.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="flex min-h-screen flex-col">
    <a href="#page" class="sr-only focus:not-sr-only focus:p-3">{{ __('Skip to the page') }}</a>
    <header class="bg-deep text-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-5 gap-y-1 px-4 py-2">
            <a href="{{ route('home') }}" class="font-display text-2xl font-bold" lang="en" dir="ltr">{{ config('family.name') }}</a>
            <div class="ms-auto flex gap-1" role="group" aria-label="{{ __('Language') }}">
                @foreach ($locales as $code => $locale)
                    <form method="post" action="{{ route('language', $code) }}">
                        @csrf
                        <button lang="{{ $code }}" dir="{{ $locale['dir'] }}" aria-pressed="{{ app()->getLocale() === $code ? 'true' : 'false' }}"
                            @class(['min-h-11 cursor-pointer rounded-lg px-2.5', 'text-base' => $code !== 'ha-Arab', 'text-xl' => $code === 'ha-Arab', 'bg-[#d98a5f] font-semibold text-[#2a1207]' => app()->getLocale() === $code])>{{ $locale['label'] }}</button>
                    </form>
                @endforeach
            </div>
            <nav class="flex items-center gap-4 max-sm:w-full">
                @auth
                    <a href="{{ route('people') }}" class="flex min-h-11 items-center underline-offset-4 hover:underline">{{ __('Family record') }}</a>
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button class="min-h-11 cursor-pointer underline-offset-4 hover:underline">{{ __('Sign out') }}</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="flex min-h-11 items-center underline-offset-4 hover:underline">{{ __('Sign in') }}</a>
                @endauth
            </nav>
        </div>
    </header>
    <main id="page" class="flex-1">{{ $slot }}</main>
    @livewireScripts
</body>
</html>
