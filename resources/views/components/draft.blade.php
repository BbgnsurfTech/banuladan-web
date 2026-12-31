{{-- Saves the form while someone types. "parts" are the properties to watch. The rest is in "draft" in resources/js/app.js and in the trait KeepsDraft. --}}
@props(['parts', 'kept' => false, 'later' => true, 'cancel' => null])
<div data-draft x-data="draft(@js($parts), @js((bool) $kept))" @draft.window="answer($event.detail)" {{ $attributes->class('flex flex-wrap items-center gap-x-5 gap-y-2') }}>
    @if ($later) <button type="button" class="button-plain" wire:click="finishLater">{{ __('Keep as a draft') }}</button> @endif
    <button type="button" class="link min-h-11 cursor-pointer" x-show="kept" x-cloak wire:click="discardDraft" wire:confirm="{{ __('Discard this draft? What you wrote here is lost.') }}">{{ __('Discard the draft') }}</button>
    @if ($cancel) <button type="button" class="link min-h-11 cursor-pointer" x-show="! kept" wire:click="{{ $cancel }}">{{ __('Cancel') }}</button> @endif
    <span class="text-soft" role="status"><span x-show="kept && ! failed" x-cloak>{{ __('Saved as a draft') }}</span></span>
    <span class="error mt-0!" x-show="failed" x-cloak>{{ __('Not saved yet. Keep this page open until there is a connection.') }}</span>
</div>
