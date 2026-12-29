@props(['person', 'note' => null])
<a href="{{ route('people.show', $person) }}" class="block rounded-lg border border-line px-4 py-3 hover:bg-tint">
    <span class="font-semibold">{{ $person->displayName() }}</span>
    @if (app()->getLocale() === 'ha-Arab') <span class="latin">{{ $person->name }}</span> @endif
    @if ($note) <span class="block text-soft">{{ $note }}</span> @endif
</a>
