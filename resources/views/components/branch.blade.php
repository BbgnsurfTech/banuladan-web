@props(['person', 'children', 'open', 'marked', 'path'])
@php($isOpen = in_array($person->id, $open, true) && $person->children_count && ! in_array($person->id, $path, true))
<li wire:key="{{ implode('-', $path) }}-{{ $person->id }}">
    <div @class(['my-1.5 flex items-stretch rounded-lg border-2', 'border-frame bg-teal text-white' => $isOpen, 'border-line' => ! $isOpen && $marked !== $person->id, 'border-clay' => $marked === $person->id, 'bg-tint' => $marked === $person->id && ! $isOpen]) @if ($marked === $person->id) data-marked @endif>
        @if ($person->children_count)
            <button wire:click="toggle({{ $person->id }})" aria-expanded="{{ $isOpen ? 'true' : 'false' }}" class="flex min-h-11 flex-1 cursor-pointer items-center gap-3 rounded-s-lg px-3 py-1.5 text-start {{ $isOpen ? 'hover:bg-deep' : 'hover:bg-tint' }}">
                <span aria-hidden="true" class="w-4 text-center font-semibold {{ $isOpen ? '' : 'text-link' }}">{{ $isOpen ? '−' : '+' }}</span>
                <span class="flex-1"><span class="font-semibold">{{ $person->displayName() }}</span>@if ($latin = $person->latinName()) <span class="latin {{ $isOpen ? 'text-white!' : '' }}">{{ $latin }}</span> @endif</span>
                <span class="{{ $isOpen ? '' : 'text-soft' }}"><span class="sr-only">{{ __('Children') }}</span> {{ $person->children_count }}</span>
            </button>
        @else
            <span class="flex min-h-11 flex-1 items-center gap-3 px-3 py-1"><span class="w-4"></span><span><span class="font-semibold">{{ $person->displayName() }}</span>@if ($latin = $person->latinName()) <span class="latin">{{ $latin }}</span> @endif</span></span>
        @endif
        @if ($person->id === auth()->user()->person_id) <span class="flex items-center px-2 font-semibold {{ $isOpen ? '' : 'text-link' }}">{{ __('You') }}</span> @endif
        <a href="{{ route('people.show', $person) }}" aria-label="{{ __('Page of :name', ['name' => $person->displayName()]) }}" class="flex min-w-11 items-center justify-center rounded-e-lg border-s border-line {{ $isOpen ? 'hover:bg-deep' : 'text-link hover:bg-tint' }}"><span aria-hidden="true" class="rtl:-scale-x-100">→</span></a>
    </div>
    @if ($isOpen)
        <ul class="ms-1 border-s-2 border-frame ps-1.5 sm:ms-5 sm:ps-4">
            @foreach ($children[$person->id] ?? [] as $child)
                <x-branch :person="$child" :$children :$open :$marked :path="[...$path, $person->id]" />
            @endforeach
        </ul>
    @endif
</li>
