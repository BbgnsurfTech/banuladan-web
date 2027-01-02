<x-admin :title="__('Credits')" :intro="__('Thank those who helped with the family book, the family record and this site.')" :$done :$problem>
    <p class="mb-8"><a class="button-plain" href="{{ route('credits') }}">{{ __('Look at the page') }}</a></p>
    <div class="card mb-8 max-w-2xl"><x-tick :label="__('Visitors without an account may read this page')" :help="__('Everybody then sees the names on it. When this is off, only members do.')" wire:model.live="open" /></div>
    <form wire:submit="save" id="credit" class="panel max-w-2xl scroll-mt-24 space-y-5">
        <h2>{{ $editing ? __('Change this credit') : __('Add someone') }}</h2>
        <x-select name="part" :label="__('What did they help with?')" :options="$labels" wire:model="part" />
        <x-input name="name" :label="__('Name')" wire:model="name" dir="auto" maxlength="200" required />
        <fieldset class="space-y-4">
            <legend class="font-semibold">{{ __('What they did (optional)') }}</legend>
            <p class="text-soft">{{ __('When a language is empty, its readers see the words of another one.') }}</p>
            @foreach (config('family.locales') as $code => $locale)
                <x-input name="did.{{ $code }}" :label="$locale['label']" :lang="$code" :dir="$locale['dir']" wire:model="did.{{ $code }}" maxlength="300" />
            @endforeach
        </fieldset>
        <div class="flex flex-wrap items-center gap-x-5 gap-y-2"><button class="button">{{ __('Save') }}</button>
            @if ($editing) <button type="button" class="link min-h-11 cursor-pointer" wire:click="startOver">{{ __('Cancel') }}</button> @endif</div>
    </form>

    @if ($parts->isEmpty()) <p class="note mt-10 max-w-2xl">{{ __('Nobody is written here yet.') }}</p> @endif
    @foreach ($parts as $which => $credits)
        <section class="mt-10 max-w-2xl" wire:key="part-{{ $which }}">
            <h2>{{ $labels[$which] }}</h2>
            <ul class="mt-4 space-y-4">
                @foreach ($credits as $credit)
                    <li class="card" wire:key="credit-{{ $credit->id }}">
                        <p class="text-lg font-semibold wrap-anywhere"><bdi>{{ $credit->name }}</bdi></p>
                        @if ($work = $credit->work()) <p class="text-soft wrap-anywhere"><bdi lang="{{ $work[0] }}">{{ $work[1] }}</bdi></p> @endif
                        <div class="mt-2 flex flex-wrap items-center gap-x-5">
                            <button type="button" class="link min-h-11 cursor-pointer" wire:click="edit({{ $credit->id }})" x-on:click="document.getElementById('credit').scrollIntoView()">{{ __('Change') }}<span class="sr-only">: {{ $credit->name }}</span></button>
                            @if (! $loop->first) <button type="button" class="link min-h-11 cursor-pointer" wire:click="move({{ $credit->id }}, true)">{{ __('Move up') }}<span class="sr-only">: {{ $credit->name }}</span></button> @endif
                            @if (! $loop->last) <button type="button" class="link min-h-11 cursor-pointer" wire:click="move({{ $credit->id }}, false)">{{ __('Move down') }}<span class="sr-only">: {{ $credit->name }}</span></button> @endif
                            <button type="button" class="link min-h-11 cursor-pointer" wire:click="remove({{ $credit->id }})" wire:confirm="{{ __('Take this name off the page?') }}">{{ __('Delete') }}<span class="sr-only">: {{ $credit->name }}</span></button>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach

    <form wire:submit="bringIn" class="card mt-10 max-w-2xl space-y-4">
        <h2>{{ __('Bring many in from a file') }}</h2>
        <div><label for="file" class="mb-1 block font-semibold">{{ __('File with the credits (JSON)') }}</label>
            <input id="file" type="file" accept=".json,application/json" class="field" wire:model="file">
            @error('file') <p class="error" role="alert">{{ $message }}</p> @enderror</div>
        <p class="text-soft">{{ __('New names are added at the end. For a name that is already here, only the words about it change.') }}</p>
        <button class="button" wire:loading.attr="disabled">{{ __('Bring it in') }}</button>
    </form>
</x-admin>
