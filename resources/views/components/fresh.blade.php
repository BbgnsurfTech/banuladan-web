{{-- How much is new since the last visit. Unlike x-count it is counted once for each page. It is there, but hidden, when nothing is new, so that the menu can stay in place: see "data-stays" in resources/js/app.js. --}}
@props(['count'])
<span data-fresh @if (! $count) hidden @endif {{ $attributes->class('inline-flex h-5.5 min-w-5.5 items-center justify-center rounded-full border-2 border-deep bg-hot px-1 font-sans text-xs leading-none font-bold text-white [&[hidden]]:hidden') }}><span class="sr-only">{{ __('New:') }} </span>{{ $count > 99 ? '99+' : $count }}</span>
