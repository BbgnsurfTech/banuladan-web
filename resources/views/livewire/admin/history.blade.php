<x-admin :title="__('History in the book')" :intro="__('Every family book opens with this history, after the cover, in each language that has a text.')" :$done :$problem>
    <form wire:submit="bringIn" class="card mb-8 max-w-2xl space-y-4">
        <h2>{{ __('Bring it in from a file') }}</h2>
        <div><label for="file" class="mb-1 block font-semibold">{{ __('File with the history (JSON)') }}</label>
            <input id="file" type="file" accept=".json,application/json" class="field" wire:model="file">
            @error('file') <p class="error" role="alert">{{ $message }}</p> @enderror</div>
        <p class="text-soft">{{ __('It takes the place of what stands here in the same languages.') }}</p>
        <button class="button" wire:loading.attr="disabled">{{ __('Bring it in') }}</button>
    </form>
    <form wire:submit="save">
        <div class="mb-4 flex flex-wrap items-center gap-2" role="group" aria-label="{{ __('Language of the texts') }}">
            @foreach (config('family.locales') as $code => $locale) <button type="button" lang="{{ $code }}" wire:click="$set('lang', '{{ $code }}')" aria-pressed="{{ $lang === $code ? 'true' : 'false' }}" class="{{ $lang === $code ? 'button' : 'button-plain' }}">{{ $locale['label'] }}</button> @endforeach
        </div>
        @if (in_array($lang, $missing, true)) <p class="note mb-4 max-w-2xl">{{ __('There is no history in this language yet, so the book leaves it out.') }}</p> @endif
        @php($dir = config("family.locales.$lang.dir"))
        <div class="panel space-y-5" wire:key="history-{{ $lang }}">
            <x-input name="texts.{{ $lang }}.title" :label="__('Title')" :lang="$lang" :dir="$dir" wire:model="texts.{{ $lang }}.title" maxlength="200" />
            <x-input name="texts.{{ $lang }}.note" :label="__('Where it comes from')" :lang="$lang" :dir="$dir" wire:model="texts.{{ $lang }}.note" maxlength="500" />
            <div><label for="history" class="mb-1 block font-semibold">{{ __('Text') }}</label>
                <textarea id="history" rows="24" class="field leading-relaxed" lang="{{ $lang }}" dir="{{ $dir }}" wire:model="texts.{{ $lang }}.text"></textarea>
                @error("texts.$lang.text") <p class="error" role="alert">{{ $message }}</p> @enderror
                <p class="mt-2 text-soft">{{ __('An empty line starts a new paragraph. Write ## before a heading, and > before each line that should stand in the middle.') }}</p></div>
            <button class="button">{{ __('Save') }}</button>
        </div>
    </form>
</x-admin>
