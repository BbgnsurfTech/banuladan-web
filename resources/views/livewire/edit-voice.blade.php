@php($says = ['csrf' => csrf_token(), 'none' => __('No microphone was found on this device.'), 'refused' => __('The browser may not use the microphone. Allow it for this site in the settings of your browser, then try again.'),
    'large' => __('This recording is too large. One recording can have up to :size MB.', ['size' => config('family.voices_size')]), 'broken' => __('The recording did not arrive. Please choose it again.'), 'expired' => __('You were signed out or lost your access. What arrived until now is kept in your draft. Load the page again.')])
<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <p class="app:hidden"><a class="inline-flex min-h-11 items-center underline underline-offset-4" href="{{ $recording ? route('voices.show', $recording) : route('voices') }}">{{ $recording ? __('Back to the recording') : __('Back to the voices') }}</a></p>
        <h1 class="mt-2">{{ $recording ? __('Change the recording') : __('Add a recording') }}</h1>
        <p class="mt-3 max-w-2xl text-lg">{{ __('Ask the elder first. Tell them who will hear it, and that it can be deleted whenever they want.') }}</p>
    </div>
</section>
<x-relief />
<div class="mx-auto max-w-page px-4 py-10">
    <form wire:submit="save" class="max-w-3xl space-y-8" x-data="recorder(@js(route('voices.part', 'TOKEN')), @js(App\Support\Voices::largest()), @js($says))">
        <x-draft-note :from="$draftFrom" />
        <section class="panel space-y-5" :data-whole="busy">
            <h2>{{ $recording ? __('Another sound, if this one should be replaced') : __('The recording') }}</h2>
            <div x-show="state === 'empty'" class="space-y-4">
                <div class="flex flex-wrap items-center gap-3">
                    <button type="button" class="button" x-show="can" x-on:click="record"><span aria-hidden="true" class="me-2 inline-block size-3.5 rounded-full bg-current"></span>{{ __('Record now') }}</button>
                    <label class="button-plain cursor-pointer focus-within:outline-2">{{ __('Choose a sound file') }}<input type="file" class="sr-only" accept="audio/*,.m4a,.mp3,.ogg,.opus,.wav,.webm,.aac,.flac" x-on:change="choose"></label>
                </div>
                <p class="text-soft">{{ __('Put the phone near the elder, in a quiet place, and keep this page open. You can also choose a voice message from WhatsApp that you saved on your phone. The largest size is :size MB.', ['size' => config('family.voices_size')]) }}</p>
            </div>
            <div x-show="state === 'recording' || state === 'paused'" x-cloak class="space-y-4">
                <p class="flex items-center gap-3 text-3xl font-semibold" role="timer"><span aria-hidden="true" class="size-4 rounded-full bg-clay" :class="state === 'recording' && 'motion-safe:animate-pulse'"></span><bdi dir="ltr" x-text="clock"></bdi> <span class="text-base font-normal text-soft" x-text="state === 'paused' ? @js(__('Paused')) : @js(__('Recording'))"></span></p>
                <div class="flex flex-wrap gap-3">
                    <button type="button" class="button" x-on:click="stop">{{ __('Finish') }}</button>
                    <button type="button" class="button-plain" x-show="state === 'recording'" x-on:click="pause">{{ __('Pause') }}</button>
                    <button type="button" class="button-plain" x-show="state === 'paused'" x-on:click="resume">{{ __('Go on') }}</button>
                </div>
                <p class="text-soft">{{ __('It is saved as you speak. Do not lock the phone or leave this page.') }}</p>
            </div>
            <div x-show="state === 'sending'" x-cloak class="space-y-2">
                <p class="font-semibold" role="status">{{ __('The recording is being sent.') }} <bdi dir="ltr" x-text="part + '%'"></bdi></p>
                <div class="h-2 overflow-hidden rounded-full bg-tint"><div class="h-full bg-teal" :style="`width:${part}%`"></div></div>
            </div>
            <div x-show="state === 'ready'" x-cloak class="space-y-3">
                <p class="font-semibold" role="status">{{ __('The recording is here. Listen to it before you save.') }}</p>
                <div wire:ignore><audio class="w-full" controls preload="metadata" :src="state === 'ready' ? (sound ?? @js(route('voices.unfinished', 'TOKEN')).replace('TOKEN', $wire.token)) : null"></audio></div>
                <button type="button" class="link min-h-11 cursor-pointer" x-on:click="confirm(@js(__('Throw this recording away and start again?'))) && over()">{{ __('Throw it away and start again') }}</button>
            </div>
            <p class="note" x-show="waiting" x-cloak role="status">{{ __('There is no connection. The rest is sent as soon as it is back. Keep this page open.') }}</p>
            <p class="error" x-show="wrong" x-cloak role="alert" x-text="wrong"></p>
            @error('token') <p class="error" role="alert">{{ $message }}</p> @enderror
        </section>

        <section class="panel space-y-5">
            <h2>{{ __('What it is') }}</h2>
            <div><livewire:person-picker wire:model="speaker" :label="__('Who speaks?')" key="speaker" />
                @error('speaker') <p class="error" role="alert">{{ $message }}</p> @enderror</div>
            <x-input name="title" :label="__('Title')" wire:model="title" dir="auto" maxlength="120" :placeholder="__('For example: How our house came to the town')" />
            <div class="grid gap-5 sm:grid-cols-2">
                <x-select name="language" :label="__('Language')" :options="App\Models\Recording::languages()" wire:model="language" />
                <x-input name="day" type="date" :label="__('Recorded on, if you know')" wire:model="day" />
            </div>
            <x-textarea name="about" :label="__('What is it about?')" rows="3" wire:model="about" maxlength="1000" />
            <details class="rounded-lg border border-line px-4 py-2" wire:ignore.self @if ($words !== '') open @endif>
                <summary class="flex min-h-11 cursor-pointer items-center font-semibold">{{ __('Write down what is said, if you can') }}</summary>
                <div class="pb-3"><x-textarea name="words" :label="__('What is said')" rows="8" wire:model="words" maxlength="20000" />
                    <p class="mt-2 text-soft">{{ __('Then those who cannot listen can read it, and the search finds it.') }}</p></div>
            </details>
        </section>

        <section class="panel space-y-5">
            <h2>{{ __('Agreement') }}</h2>
            <x-select name="consent" :label="__('Who agreed?')" :options="['self' => __('The one who speaks'), 'family' => __('Someone for them, because they passed away or cannot decide')]" wire:model="consent" />
            <div wire:show="consent === 'family'"><x-input name="consent_name" :label="__('Who agreed for them?')" wire:model="consent_name" dir="auto" maxlength="120" /></div>
            <x-input name="consent_on" type="date" :label="__('On which day?')" wire:model="consent_on" />
            <x-select name="audience" :label="__('Who may listen?')" :options="['family' => __('Every member of the family')] + ($houses ? ['house' => __('Only one house')] : []) + ['keepers' => __('Only those who look after it')]" wire:model="audience" />
            <div wire:show="audience === 'house'"><x-select name="house" :label="__('Which house?')" :options="['' => __('Choose')] + $houses" wire:model="house" /></div>
            <p class="text-soft" wire:show="audience === 'keepers'">{{ __('You, the one who speaks, their custodian, the elders and the administrators.') }}</p>
            <div><x-tick :label="__('They know who may listen, and they agreed')" wire:model="agreed" />
                @error('agreed') <p class="error" role="alert">{{ $message }}</p> @enderror
                @if ($recording) <p class="text-soft">{{ __('Mark this again only when you change the sound, who speaks, the agreement or who may listen.') }}</p> @endif</div>
        </section>

        <div class="space-y-4">
            <button class="button disabled:opacity-60" :disabled="busy">{{ __('Save the recording') }}</button>
            @if (! $recording) <x-draft :parts="['speaker', 'token', 'seconds', 'title', 'language', 'day', 'about', 'words', 'audience', 'house', 'consent', 'consent_name', 'consent_on']" :kept="$draftFrom" /> @endif
        </div>
    </form>
</div>
</div>
