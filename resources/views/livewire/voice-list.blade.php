<div>
<section class="hero">
    <div class="mx-auto flex max-w-page flex-col gap-6 px-4 py-8 md:flex-row md:items-end md:justify-between md:py-12">
        <div>
            <h1>{{ __('Voices of the elders') }}</h1>
            <p class="mt-3 max-w-2xl text-lg">{{ __('Stories, names, prayers and advice, told by the elders themselves and kept for those who come after.') }}</p>
        </div>
        <a class="button flex-none self-start md:self-auto" href="{{ route('voices.new') }}">{{ __('Add a recording') }}</a>
    </div>
</section>
<x-relief />
<div class="mx-auto max-w-page px-4 py-10">
    @if ($voices->isNotEmpty() || $search !== '' || $language !== '')
        <div class="grid gap-4 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
            <div>
                <label for="search" class="mb-1 block font-semibold">{{ __('Search by name, title or what is said') }}</label>
                <input id="search" type="search" wire:model.live.debounce.300ms="search" class="field" autocomplete="off" dir="auto">
            </div>
            @if (count($languages) > 2 || $language !== '') <x-select name="language" :label="__('Language')" :options="$languages" wire:model.live="language" /> @endif
        </div>
    @endif
    @if ($voices->isEmpty())
        <p class="note mt-6 max-w-xl">{{ $search !== '' || $language !== '' ? __('Nothing like that yet. Try another word, or choose All.') : __('There is no recording yet. Sit with an elder, ask if they agree, and let them tell what the family should not forget.') }}</p>
    @endif
    <ul class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($voices as $voice)
            <li wire:key="voice-{{ $voice->id }}">
                <a href="{{ route('voices.show', $voice) }}" class="flex h-full flex-col rounded-xl border-[1.5px] border-line border-t-[6px] border-t-clay bg-page p-4 wrap-anywhere hover:border-frame hover:bg-tint">
                    <span class="flex items-center gap-3"><x-face :name="$voice->person->displayName()" :picture="app(App\Support\Pictures::class)->of($voice->person)" />
                        <span class="min-w-0"><span class="block font-semibold">{{ $voice->person->displayName() }}</span><span class="block text-sm"><x-child-of :person="$voice->person" /></span></span></span>
                    <span class="mt-3 text-lg leading-snug font-semibold" dir="auto">{{ $voice->title }}</span>
                    @if ($voice->about) <span class="mt-2 line-clamp-3 text-soft" dir="auto">{{ $voice->about }}</span> @endif
                    <span class="mt-auto flex flex-wrap gap-x-4 pt-4 text-sm text-soft"><span>{{ App\Models\Recording::languages()[$voice->language] }}</span>@if ($voice->length()) <span>{{ __('Length: :time', ['time' => $voice->length()]) }}</span> @endif
                        @if ($voice->audience !== 'family') <span class="font-semibold">{{ $voice->audienceText() }}</span> @endif</span>
                </a>
            </li>
        @endforeach
    </ul>
    <div class="mt-8"><x-pages :items="$voices" /></div>
</div>
</div>
