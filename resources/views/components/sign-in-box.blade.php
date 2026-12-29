@props(['title'])
<x-page :title="$title">
    <div class="mx-auto max-w-md px-4 py-12">
        <h1>{{ $title }}</h1>
        @if (session('status'))
            <p class="mt-4 rounded-lg bg-tint p-4" role="status">{{ session('status') }}</p>
        @endif
        <div class="mt-6 space-y-5">{{ $slot }}</div>
    </div>
</x-page>
