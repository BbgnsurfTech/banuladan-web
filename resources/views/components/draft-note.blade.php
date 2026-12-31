@props(['from'])
@if ($from)
    <div {{ $attributes->class('note flex flex-wrap items-center gap-x-5 gap-y-1') }}>
        <p>{{ __('This is your draft from :time. Go on where you stopped.', ['time' => $from]) }}</p>
        <button type="button" class="link min-h-11 cursor-pointer" wire:click="discardDraft" wire:confirm="{{ __('Discard this draft? What you wrote here is lost.') }}">{{ __('Discard the draft') }}</button>
    </div>
@endif
