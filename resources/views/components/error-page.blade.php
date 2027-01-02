@props(['title', 'hausa', 'text', 'hausaText'])
{{-- Shown when something went wrong, so it asks nothing of the database, the session or the language. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} | {{ config('family.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @vite('resources/css/app.css')
</head>
<body class="hero flex min-h-screen flex-col">
    <main class="mx-auto flex w-full max-w-page flex-1 flex-col items-start justify-center gap-6 px-4 py-12">
        <img src="{{ asset('brand/logo-medium.webp') }}" alt="" width="480" height="480" class="size-36">
        <h1>{{ $title }}</h1>
        <p class="max-w-xl text-lg">{{ $text }}</p>
        <div lang="ha"><p class="text-2xl font-semibold">{{ $hausa }}</p><p class="mt-2 max-w-xl text-lg">{{ $hausaText }}</p></div>
        <a href="{{ url('/') }}" class="button">{{ config('family.name') }}</a>
    </main>
    <x-relief />
</body>
</html>
