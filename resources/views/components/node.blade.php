@props(['person', 'marked' => null, 'open' => false, 'parent' => null])
@php($you = $person->id === auth()->user()->person_id)
@php($mother = config('family.through') && ! $person->concealed() && (app(App\Support\Kinship::class)->through($person->id)['by'] ?? '') === 'mother')
@php($name = 'flex min-h-11 flex-1 flex-col justify-center px-3 py-1.5 text-start')
<li {{ $attributes }} data-id="{{ $person->id }}" data-parent="{{ $parent }}" @if ($open) data-open @endif @if ($marked === $person->id) data-marked @endif @class(['node', 'open' => $open, 'marked' => $marked === $person->id, 'mothers' => $mother])>
    @if ($person->children_count)
        <button wire:click="toggle({{ $person->id }})" aria-expanded="{{ $open ? 'true' : 'false' }}" class="{{ $name }} cursor-pointer">
    @else
        <a href="{{ route('people.show', $person) }}" class="{{ $name }}">
    @endif
        <span>{{ $person->displayName() }}@if ($mother) <i class="half" title="{{ __('Through the mother') }}"></i><span class="sr-only">, {{ __('Through the mother') }}</span>@endif</span>
        @if ($latin = $person->latinName()) <span class="latin">{{ $latin }}</span> @endif
        @if ($you) <small>{{ __('You') }}</small> @elseif ($late = App\Livewire\FamilyTree::late($person)) <small>{{ $late }}</small> @endif
    @if ($person->children_count) </button> @else </a> @endif
    <a href="{{ route('people.show', $person) }}" class="count" aria-label="{{ __('Page of :name', ['name' => $person->displayName()]) }}"><span aria-hidden="true">{{ $person->children_count ?: '•' }}</span></a>
</li>
