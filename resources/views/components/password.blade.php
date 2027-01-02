{{-- A password with an eye beside it, which shows what was typed. It reads from left to right, so the eye is on the right in every language. --}}
@props(['id'])
<div class="relative" dir="ltr" x-data="{ shown: false }" x-on:submit.window="shown = false">
    <input id="{{ $id }}" type="password" x-bind:type="shown ? 'text' : 'password'" autocapitalize="none" autocorrect="off" spellcheck="false" {{ $attributes->class('field password') }}>
    {{-- wire:ignore: Livewire would take away what Alpine wrote here. Pressing the eye leaves the keyboard of a phone open. --}}
    <button type="button" class="eye" wire:ignore x-cloak aria-controls="{{ $id }}" aria-label="{{ __('Show password') }}" title="{{ __('Show password') }}" x-bind:aria-pressed="shown" x-on:mousedown.prevent x-on:click="shown = ! shown">
        <x-icon name="eye" x-show="! shown" /><x-icon name="eye-off" x-show="shown" />
    </button>
</div>
