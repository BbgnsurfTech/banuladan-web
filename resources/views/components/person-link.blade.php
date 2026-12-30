@props(['person', 'note' => null])
<a href="{{ route('people.show', $person) }}" class="block rounded-lg border-2 border-line px-4 py-3 hover:border-frame hover:bg-tint">
    <span class="font-semibold">{{ $person->displayName() }}</span>
    @if ($latin = $person->latinName()) <span class="latin">{{ $latin }}</span> @endif
    @if ($note) <span class="block text-soft">{{ $note }}</span> @endif
</a>
