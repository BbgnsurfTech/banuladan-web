@props(['person', 'place' => null, 'end' => false])
@php($parent = $person->parents->first())
<a href="{{ route('people.show', $person) }}" @class(['kin', 'end' => $end])>
    <b>{{ $person->displayName() }}</b>
    @if ($latin = $person->latinName()) <span class="latin">{{ $latin }}</span> @endif
    @if ($end || ! $place)
        @if ($parent && ! $person->concealed()) <small>{{ __(['m' => 'Son of :name', 'f' => 'Daughter of :name'][$person->sex] ?? 'Child of :name', ['name' => $parent->displayName()]) }}</small> @endif
    @else
        <small>{{ $place }}</small>
    @endif
</a>
