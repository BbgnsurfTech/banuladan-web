{{-- How much is new since the last visit. Unlike x-count it is counted once for each page. --}}
@props(['count'])
@if ($count) <span {{ $attributes->class('inline-flex h-5.5 min-w-5.5 items-center justify-center rounded-full border-2 border-deep bg-hot px-1 font-sans text-xs leading-none font-bold text-white') }}><span class="sr-only">{{ __('New:') }} </span>{{ $count > 99 ? '99+' : $count }}</span> @endif
