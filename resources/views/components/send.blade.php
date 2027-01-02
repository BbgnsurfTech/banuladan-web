@props(['for'])
{{-- The button of a form with a file. Pressed while the file is still on its way, it says so and goes on by itself afterwards. --}}
<button wire:loading.attr="disabled" wire:target="{{ $for }}" :aria-disabled="waiting" {{ $attributes->class('button aria-disabled:opacity-60') }}><span x-show="! waiting">{{ $slot }}</span><span x-show="waiting" x-cloak>{{ __('Sending the file') }}</span></button>
