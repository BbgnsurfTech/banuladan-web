@props(['title'])
<x-page :title="$title">
    <x-gate :title="$title">
        @if (session('status')) <p class="note mb-5" role="status">{{ session('status') }}</p> @endif
        <div class="space-y-5">{{ $slot }}</div>
    </x-gate>
</x-page>
