{{-- How many relatives recommend a seller, and how many of them are close to the reader. Needs the praises with their members to be loaded. --}}
@props(['shop'])
@if ($count = $shop->praises->count())
    @php($close = $shop->praises->filter(fn ($praise) => auth()->user()->closeTo($praise->user))->count())
    <span {{ $attributes->class('flex items-start gap-1.5 text-sm font-semibold text-link') }}><x-icon name="credits" class="size-5!" /> <span>{{ $close ? __('Recommended by :count, close to you: :close', ['count' => $count, 'close' => $close]) : __('Recommended by :count', ['count' => $count]) }}</span></span>
@endif
