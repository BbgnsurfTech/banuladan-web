@props(['person', 'marked' => null, 'open' => false])
{{-- One person in a row of the tree on a phone. --}}
@php($mother = App\Livewire\FamilyTree::mothers($person))
<li {{ $attributes }} @if ($open) data-open @endif @if ($marked === $person->id) data-marked @endif @class(['tree-face', 'open' => $open, 'marked' => $marked === $person->id, 'mothers' => $mother])>
    @if ($person->children_count)
        <button type="button" wire:click="toggle({{ $person->id }})" wire:loading.class="waiting" wire:target="toggle({{ $person->id }})" aria-expanded="{{ $open ? 'true' : 'false' }}">
    @else
        <a href="{{ route('people.show', $person) }}">
    @endif
        <span class="halo">
            <x-avatar :$person />
            @if ($person->children_count) <b aria-hidden="true">{{ $person->children_count }}</b> @endif
        </span>
        <span class="name">{{ $person->displayName() }}@if ($mother) <i class="half" title="{{ __('Through the mother') }}"></i><span class="sr-only">, {{ __('Through the mother') }}</span>@endif</span>
        @if ($latin = $person->latinName()) <span class="latin">{{ $latin }}</span> @endif
        @if ($person->id === auth()->user()->person_id) <small class="you">{{ __('You') }}</small> @elseif ($late = App\Livewire\FamilyTree::late($person)) <small>{{ $late }}</small> @endif
        @if ($person->children_count) <span class="sr-only">{{ __('children recorded: :count', ['count' => $person->children_count]) }}</span> @endif
    @if ($person->children_count) </button> @else </a> @endif
</li>
