<x-admin :title="__('Front page')" :intro="__('What visitors read. A text that is empty in one language is shown in English.')" :$done :$problem>
    <form wire:submit="save">
        <div class="mb-6 flex flex-wrap items-center gap-2" role="group" aria-label="{{ __('Language of the texts') }}">
            @foreach (config('family.locales') as $code => $locale) <button type="button" lang="{{ $code }}" wire:click="$set('lang', '{{ $code }}')" aria-pressed="{{ $lang === $code ? 'true' : 'false' }}" class="{{ $lang === $code ? 'button' : 'button-plain' }}">{{ $locale['label'] }}</button> @endforeach
            @if ($lang !== 'en' && $ai) <button type="button" class="link min-h-11 cursor-pointer px-3" wire:click="translate" wire:loading.attr="disabled" wire:target="translate"><span wire:loading.remove wire:target="translate">{{ __('Fill the empty texts with AI') }}</span><span wire:loading wire:target="translate">{{ __('Working on it') }}</span></button> @endif
        </div>
        @php($dir = config("family.locales.$lang.dir"))
        <div class="panel space-y-5" wire:key="texts-{{ $lang }}">
            @foreach ($fields as $name => $label)
                <div><label for="{{ $name }}" class="mb-1 block font-semibold">{{ $label }}</label>
                    <textarea id="{{ $name }}" rows="{{ in_array($name, ['title', 'story_title', 'caption']) ? 1 : 3 }}" class="field" lang="{{ $lang }}" dir="{{ $dir }}" wire:model="texts.{{ $name }}.{{ $lang }}" @if ($lang !== 'en') placeholder="{{ $texts[$name]['en'] }}" @endif></textarea></div>
            @endforeach
        </div>
        <h2 class="mt-10">{{ __('The story, step by step') }}</h2>
        <ol class="mt-4 space-y-4">
            @foreach ($story as $at => $step)
                <li class="card space-y-3" wire:key="step-{{ $at }}-{{ $lang }}">
                    <label class="block"><span class="mb-1 block font-semibold">{{ __('Title') }} {{ $at + 1 }}</span><input class="field" lang="{{ $lang }}" dir="{{ $dir }}" wire:model="story.{{ $at }}.title.{{ $lang }}" @if ($lang !== 'en') placeholder="{{ $step['title']['en'] }}" @endif></label>
                    <label class="block"><span class="mb-1 block font-semibold">{{ __('Text') }}</span><textarea rows="4" class="field" lang="{{ $lang }}" dir="{{ $dir }}" wire:model="story.{{ $at }}.text.{{ $lang }}" @if ($lang !== 'en') placeholder="{{ $step['text']['en'] }}" @endif></textarea></label>
                    <p class="flex gap-6">@if ($at) <button type="button" class="link min-h-11 cursor-pointer" wire:click="moveUp({{ $at }})">{{ __('Move up') }}</button> @endif <button type="button" class="link min-h-11 cursor-pointer" wire:click="removeStep({{ $at }})">{{ __('Remove') }}</button></p>
                </li>
            @endforeach
        </ol>
        <button type="button" class="button-plain mt-4" wire:click="addStep">{{ __('Add a step') }}</button>
        <div class="card mt-10 space-y-5">
            <livewire:person-picker wire:model="founder" :label="__('The founder, whose children are the branches')" key="founder" />
            <x-tick :label="__('Show visitors the names of the branches')" :help="__('Members always see them. The name of a living person is never shown to visitors.')" wire:model="names" />
        </div>
        <button class="button mt-8">{{ __('Save') }}</button>
        <a class="link ms-4 inline-flex min-h-11 items-center" href="{{ route('home') }}" target="_blank">{{ __('Look at the front page') }}</a>
    </form>
</x-admin>
