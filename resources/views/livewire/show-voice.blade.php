@php($person = $recording->person)
<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <p class="app:hidden"><a class="inline-flex min-h-11 items-center underline underline-offset-4" href="{{ route('voices') }}">{{ __('Back to the voices') }}</a></p>
        <h1 class="mt-2 wrap-anywhere" dir="auto">{{ $recording->title }}</h1>
        <p class="mt-3 text-lg">{{ __('Told by :name', ['name' => $person->displayName()]) }}</p>
        @if ($keeps)
            <div class="mt-6 flex flex-wrap gap-3">
                <a class="button-light" href="{{ route('voices.edit', $recording) }}">{{ __('Change the recording') }}</a>
                @if ($there) <a class="button-light" href="{{ route('voices.play', [$recording, 'download' => 1]) }}" download>{{ __('Keep a copy') }}</a> @endif
                <button type="button" class="button-light cursor-pointer" wire:click="delete" wire:confirm="{{ __('Delete this recording for good? The sound cannot be brought back.') }}">{{ __('Delete') }}</button>
            </div>
        @endif
    </div>
</section>
<x-relief />
<div class="mx-auto grid max-w-page items-start gap-10 px-4 py-10 lg:grid-cols-[minmax(0,1fr)_23rem]">
<div class="min-w-0 space-y-8">
    @if ($there)
        <div wire:ignore x-data="player">
            <audio x-ref="sound" class="w-full" controls controlslist="nodownload" preload="metadata" src="{{ route('voices.play', $recording) }}" aria-label="{{ $recording->title }}" x-on:loadedmetadata="look" x-on:durationchange="look" x-on:timeupdate="at = $el.currentTime"></audio>
            @if ($recording->seconds)
                <label x-show="endless" x-cloak class="mt-3 block"><span class="flex justify-between gap-4 text-soft"><span>{{ __('Move to another place') }}</span><bdi dir="ltr" x-text="time(at) + ' / {{ $recording->length() }}'"></bdi></span>
                    <input type="range" dir="ltr" class="mt-1 h-11 w-full cursor-pointer accent-teal" min="0" max="{{ $recording->seconds }}" step="1" :value="at" x-on:input="move($el.value)"></label>
            @endif
        </div>
    @else <p class="note">{{ __('The sound file is not on the site any more. Who has a copy can add it again under “Change the recording”.') }}</p> @endif
    @if ($recording->about) <p class="max-w-2xl text-lg whitespace-pre-line wrap-anywhere" dir="auto">{{ $recording->about }}</p> @endif
    @if ($recording->words)
        <section>
            <h2>{{ __('What is said') }}</h2>
            <p class="mt-3 max-w-2xl text-lg whitespace-pre-line wrap-anywhere" dir="auto">{{ $recording->words }}</p>
        </section>
    @endif
</div>
<div class="space-y-6">
    <section class="card">
        <h2>{{ __('Who speaks') }}</h2>
        <div class="mt-4">@if ($person->concealed()) <span class="font-semibold">{{ $person->displayName() }}</span> @else <x-person-link :$person /> @endif</div>
        <dl class="facts mt-5">
            <dt class="text-soft">{{ __('Language') }}</dt><dd>{{ App\Models\Recording::languages()[$recording->language] }}</dd>
            @if ($recording->length()) <dt class="text-soft">{{ __('Length') }}</dt><dd><bdi>{{ $recording->length() }}</bdi></dd> @endif
            @if ($recording->recorded_on) <dt class="text-soft">{{ __('Recorded on') }}</dt><dd>{{ $recording->recorded_on->format('d/m/Y') }}</dd> @endif
            <dt class="text-soft">{{ __('Added by') }}</dt><dd><bdi>{{ $recording->user?->shownName() ?? __('Someone who has no account any more') }}</bdi></dd>
        </dl>
    </section>
    <section class="card">
        <h2>{{ __('Agreement') }}</h2>
        <p class="mt-3">{{ $recording->consent === 'self' ? __('They agreed themselves on :date.', ['date' => $recording->consent_on->format('d/m/Y')]) : __(':name agreed for them on :date.', ['name' => $recording->consent_name, 'date' => $recording->consent_on->format('d/m/Y')]) }}</p>
        <p class="mt-3"><span class="font-semibold">{{ __('Who may listen') }}:</span> {{ $recording->audienceText() }}</p>
        <p class="mt-3 text-soft">{{ __('Please do not send it to people outside the family. If they change their mind, a custodian can delete it at any time.') }}</p>
    </section>
</div>
</div>
</div>
