@php($id = 'find-'.$this->getId())
<div class="relative">
    <label for="{{ $id }}" class="mb-1 block font-semibold">{{ $label }}</label>
    @if ($chosen)
        <div class="flex min-h-11 items-center gap-3 rounded-lg border border-soft px-3 py-1">
            <span class="flex-1"><span class="font-semibold">{{ $chosen->displayName() }}</span>
                @if ($latin = $chosen->latinName()) <span class="latin">{{ $latin }}</span> @endif
                <x-child-of :person="$chosen" />
            </span>
            <button type="button" id="{{ $id }}" class="link min-h-11 cursor-pointer" wire:click="clear">{{ __('Change') }}</button>
        </div>
    @else
        <input id="{{ $id }}" type="search" class="field" dir="auto" autocomplete="off" wire:model.live.debounce.300ms="search" placeholder="{{ __('Name, then a parent\'s name') }}">
        <div role="status">
            @if (trim($search) !== '' && ! $total) <p class="mt-2">{{ __('No one by that name. Try another spelling.') }}</p> @endif
            @if ($total > $people->count()) <p class="sr-only">{{ __('Names: :count', ['count' => $total]) }}. {{ __('Type more of the name to see fewer.') }}</p> @endif
        </div>
        @if ($people->isNotEmpty())
        <ul class="absolute inset-x-0 top-full z-20 mt-1 max-h-96 divide-y divide-line overflow-auto rounded-lg border-[1.5px] border-frame bg-page shadow-xl">
            @if ($near) <li class="px-4 py-2 text-sm text-soft">{{ __('Nobody is written exactly like this. These names are close.') }}</li> @endif
            @foreach ($people as $person)
                <li wire:key="{{ $person->id }}">
                    <button type="button" wire:click="choose({{ $person->id }})" class="block w-full cursor-pointer px-4 py-2 text-start hover:bg-tint">
                        <span class="font-semibold">{{ $person->displayName() }}</span>
                        @if ($latin = $person->latinName()) <span class="latin">{{ $latin }}</span> @endif
                        <x-child-of :person="$person" :deep="true" />
                    </button>
                </li>
            @endforeach
            @if ($total > $people->count()) <li class="px-4 py-2 text-sm text-soft">{{ __('Names: :count', ['count' => $total]) }}. {{ __('Type more of the name to see fewer.') }}</li> @endif
        </ul>
        @endif
    @endif
</div>
