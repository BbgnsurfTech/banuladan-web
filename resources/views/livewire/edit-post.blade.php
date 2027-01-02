@php($locales = config('family.locales'))
@php($first = app()->getLocale())
<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <p class="app:hidden"><a class="inline-flex min-h-11 items-center underline underline-offset-4" href="{{ $post ? route('news.show', $post) : route('news') }}">{{ $post ? __('See my announcement') : __('Back to Family life') }}</a></p>
        <h1 class="mt-2">{{ $post ? __('Change my announcement') : __('Share news') }}</h1>
        <p class="mt-3 max-w-2xl text-lg">{{ __('Tell the family about a wedding, a naming ceremony or a loss, invite them to a gathering, or show an old photograph.') }}</p>
    </div>
</section>
<x-relief />
<div class="mx-auto max-w-3xl px-4 py-10">
    <x-draft-note :from="$draftFrom" class="mb-8" />
    <form wire:submit="save" class="space-y-8" x-data="{ sending: 0 }" @photo-start="sending++" @photo-end="sending--">
        <section class="panel space-y-5">
            <x-select name="kind" :label="__('What is it about?')" :options="['' => __('Choose')] + $kinds" wire:model.live="kind" required />
            <x-select name="house" :label="__('Who should read it?')" :options="['' => __('The whole family')] + array_map(fn ($name) => __('Only the house of :name', ['name' => $name]), $houses)" wire:model="house" />
        </section>

        @if ($ai)
            <section class="card space-y-4">
                <h2>{{ __('Let :helper write it', ['helper' => App\Support\Assistant::name()]) }}</h2>
                <p>{{ __('Write only the facts, in any language: who, what, when and where. You get the words in English, Hausa and Ajami, and you correct them before you share.') }}</p>
                <x-textarea name="facts" :label="__('The facts')" rows="3" wire:model="facts" maxlength="2000" />
                <button type="button" class="button-plain" wire:click="compose" wire:loading.attr="disabled" wire:target="compose">{{ __('Write it for me') }}</button>
                @if ($missing !== '') <p class="note">{{ __('Relatives may also ask:') }} <bdi>{{ $missing }}</bdi></p> @endif
                <p class="text-sm text-soft">{{ $service ? __('The facts are sent to :service, an AI service outside this site. Leave out what should stay in the family.', ['service' => $service]) : __('The facts are sent to an AI service outside this site. Leave out what should stay in the family.') }}</p>
            </section>
        @endif

        <section class="panel space-y-5">
            <h2>{{ __('The words') }}</h2>
            <x-input :name="'texts.'.$first.'.title'" :label="__('Title')" wire:model="texts.{{ $first }}.title" dir="auto" maxlength="120" />
            <x-textarea :name="'texts.'.$first.'.text'" :label="__('What do you want to say?')" rows="7" wire:model="texts.{{ $first }}.text" maxlength="4000" />
            @foreach ($locales as $code => $locale)
                @continue($code === $first)
                <details class="rounded-lg border border-line px-4 py-2" wire:key="words-{{ $code }}" @if (implode('', $texts[$code]) !== '') open @endif>
                    <summary class="flex min-h-11 cursor-pointer items-center font-semibold">{{ __('Also in') }}&nbsp;<span lang="{{ $code }}" dir="{{ $locale['dir'] }}">{{ $locale['label'] }}</span></summary>
                    <div class="space-y-4 pb-3">
                        <x-input :name="'texts.'.$code.'.title'" :label="__('Title')" wire:model="texts.{{ $code }}.title" dir="auto" lang="{{ $code }}" maxlength="120" />
                        <x-textarea :name="'texts.'.$code.'.text'" :label="__('What do you want to say?')" rows="7" wire:model="texts.{{ $code }}.text" lang="{{ $code }}" maxlength="4000" />
                    </div>
                </details>
            @endforeach
            <p class="text-soft">{{ __('One language is enough. Who reads the site in another language then sees these words.') }}</p>
        </section>

        <section class="panel space-y-5">
            <h2>{{ __('Day and place') }}</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input name="day" type="date" :label="__('Day')" wire:model="day" />
                <x-input name="time" type="time" :label="__('Time')" wire:model="time" />
            </div>
            <x-input name="place" :label="__('Place')" wire:model="place" dir="auto" maxlength="160" />
            <x-tick :label="__('Ask who is coming')" :help="__('Relatives answer yes, maybe or no, and how many they bring. Only you and the elders see the names.')" wire:model="replies" />
        </section>

        <section class="panel">
            <x-photo name="picture" :label="$kind === 'photograph' ? __('The photograph') : __('A picture, if you have one')" :current="$post?->picture ? route('picture', [$post->picture, App\Support\Pictures::CARD]) : null" :help="__('Ask the people in it first. A draft does not keep the picture.')">
                @if ($post?->picture && $kind !== 'photograph') <button type="button" class="link mt-2 min-h-11 cursor-pointer" wire:click="removePicture" wire:confirm="{{ __('Remove this picture?') }}">{{ __('Remove this picture') }}</button> @endif
            </x-photo>
        </section>

        <div class="space-y-4">
            <button class="button disabled:opacity-60" :disabled="sending > 0">{{ $post ? __('Save') : __('Share it') }}</button>
            @if (! $post) <x-draft :parts="['kind', 'texts', 'house', 'day', 'time', 'place', 'replies', 'facts']" :kept="$draftFrom" /> @endif
        </div>
    </form>
</div>
</div>
