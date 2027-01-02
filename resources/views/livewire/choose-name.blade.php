<div>
    @if ($claim->person && ! $changing)
        <p class="text-lg">{{ __('Thank you. A custodian will look at your choice. We will email you when they have decided.') }}</p>
        <div class="panel mt-6">
            <h2 class="text-xl">{{ $claim->missing ? __('Where you belong') : __('You said that this is you') }}</h2>
            <x-chosen :$claim />
            <button type="button" class="button-plain mt-5" wire:click="change">{{ __('Choose again') }}</button>
        </div>
    @elseif ($person)
        <button type="button" class="link min-h-11 cursor-pointer" wire:click="back">{{ __('Back to the names') }}</button>
        <x-draft-note :from="$draftFrom" class="mt-3" />
        <form wire:submit="save" class="mt-3 space-y-6" novalidate>
            <div class="rounded-2xl bg-tint p-4">
                <span class="text-xl font-semibold">{{ $person->displayName() }}</span>
                @if ($latin = $person->latinName()) <span class="latin">{{ $latin }}</span> @endif
                <x-child-of :$person :deep="true" />
            </div>
            <fieldset>
                <legend class="mb-1 font-semibold">{{ __('Who is this person to you?') }}</legend>
                @foreach (['me' => __('This is me'), 'parent' => __('My father or mother'), 'grandparent' => __('My grandfather or grandmother'), 'great' => __('My great-grandfather or great-grandmother')] as $value => $text)
                    <label class="flex min-h-11 cursor-pointer items-center gap-3"><input type="radio" name="link" value="{{ $value }}" wire:model.live="link" class="size-5 flex-none accent-teal"> {{ $text }}</label>
                @endforeach
                @error('link') <p class="error" role="alert">{{ $message }}</p> @enderror
            </fieldset>
            @if ($needed)
                <p class="text-soft">{{ __('Write each name by itself, without the father\'s name.') }}</p>
                @foreach ($needed as $who)
                    <fieldset class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_12rem]" wire:key="missing-{{ $who }}">
                        <legend class="sr-only">{{ ['me' => __('Your name'), 'parent' => __('Your father or mother'), 'grandparent' => __('Your grandfather or grandmother')][$who] }}</legend>
                        <x-input :name="'missing.'.$who.'.name'" :label="['me' => __('Your name'), 'parent' => __('Your father or mother'), 'grandparent' => __('Your grandfather or grandmother')][$who]" wire:model="missing.{{ $who }}.name" dir="auto" maxlength="100" required />
                        <x-select :name="'missing.'.$who.'.sex'" :label="$who === 'me' ? __('Male or female') : __('Who is this?')" :options="['' => __('Choose')] + ['me' => ['m' => __('Male'), 'f' => __('Female')], 'parent' => ['m' => __('My father'), 'f' => __('My mother')], 'grandparent' => ['m' => __('My grandfather'), 'f' => __('My grandmother')]][$who]" wire:model="missing.{{ $who }}.sex" required />
                    </fieldset>
                @endforeach
            @endif
            <div class="flex flex-wrap items-center gap-5"><button class="button">{{ __('Send my choice') }}</button><x-draft :parts="['link', 'missing']" :kept="$draftFrom !== '' || $person" :later="false" /></div>
        </form>
    @else
        <p class="text-lg">{{ __('Look for your name in the family tree, so that a custodian can let you in sooner.') }}</p>
        <p class="mt-2 text-soft">{{ __('If your name is not there yet, choose your father, mother or a grandparent.') }}</p>
        <div class="mt-6">
            <label for="search" class="mb-1 block font-semibold">{{ __('Name, then your father\'s name') }}</label>
            <input id="search" type="search" class="field" dir="auto" autocomplete="off" wire:model.live.debounce.400ms="search">
            @error('search') <p class="error" role="alert">{{ $message }}</p> @enderror
        </div>
        <div class="mt-6" role="status">
            @if ($asked)
                @if ($found->isEmpty()) <p>{{ __('No one by that name. Try another spelling.') }}</p>
                @elseif ($near) <p>{{ __('Nobody is written exactly like this. These names are close.') }}</p>
                @elseif ($found->count() === 20) <p>{{ __('Many people have this name. Add the father\'s name to see fewer.') }}</p> @endif
            @endif
        </div>
        @if (! $asked && $open->isNotEmpty())
            <h2 class="text-xl">{{ __('Or go down the family tree') }}</h2>
            <nav class="mt-2 flex flex-wrap items-center gap-x-2" aria-label="{{ __('Family tree') }}">
                @foreach ($open as $one)
                    @if (! $loop->first) <span aria-hidden="true" class="text-soft">/</span> @endif
                    @if ($loop->last) <span class="inline-flex min-h-11 items-center font-semibold" aria-current="true">{{ $one->displayName() }}</span>
                    @else <button type="button" class="link min-h-11 cursor-pointer" wire:click="open({{ $one->id }})">{{ $one->displayName() }}</button> @endif
                @endforeach
            </nav>
            <p class="text-soft">{{ $found->isEmpty() ? __('No children are recorded here.') : __('Children of :name', ['name' => $open->last()->displayName()]) }}</p>
            @if (! $open->last()->name_hidden) <button type="button" class="button-plain mt-2" wire:click="choose({{ $open->last()->id }})">{{ __('Choose :name', ['name' => $open->last()->displayName()]) }}</button> @endif
        @endif
        <ul class="mt-4 divide-y divide-line border-y border-line">
            @foreach ($found as $one)
                <li class="flex flex-wrap items-center gap-x-4 gap-y-2 py-3" wire:key="name-{{ $one->id }}">
                    <span class="min-w-full flex-1 sm:min-w-40"><span class="font-semibold">{{ $one->displayName() }}</span>
                        @if ($latin = $one->latinName()) <span class="latin">{{ $latin }}</span> @endif
                        @if ($asked) <x-child-of :person="$one" :deep="true" /> @endif</span>
                    @if ($one->children_count) <button type="button" class="link min-h-11 cursor-pointer" wire:click="open({{ $one->id }})" aria-label="{{ __('Children of :name', ['name' => $one->displayName()]) }}">{{ __('Children') }} ({{ $one->children_count }})</button> @endif
                    <button type="button" class="button-plain" wire:click="choose({{ $one->id }})" aria-label="{{ __('Choose :name', ['name' => $one->displayName()]) }}">{{ __('Choose') }}</button>
                </li>
            @endforeach
        </ul>
        @if ($changing) <p class="mt-4"><button type="button" class="link min-h-11 cursor-pointer" wire:click="keep">{{ __('Keep my choice as it was') }}</button></p> @endif
    @endif
</div>
