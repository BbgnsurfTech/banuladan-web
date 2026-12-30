{{-- How many requests are waiting. It stays in step with the page through the event "requests-counted". --}}
@props(['count'])
<span x-show="waiting" x-text="waiting > 99 ? '99+' : waiting" @if (! $count) style="display: none" @endif {{ $attributes->class('inline-flex h-5.5 min-w-5.5 items-center justify-center rounded-full border-2 border-deep bg-hot px-1 font-sans text-xs leading-none font-bold text-white') }}>{{ $count > 99 ? '99+' : $count }}</span>
