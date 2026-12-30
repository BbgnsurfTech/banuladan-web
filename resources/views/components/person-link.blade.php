@props(['person', 'note' => null])
<a href="{{ route('people.show', $person) }}" class="flex [li>&]:h-full items-center gap-3 rounded-xl border-[1.5px] border-line bg-page px-3 py-3 hover:border-frame hover:bg-tint">
    <x-face :name="$person->displayName()" :picture="app(App\Support\Pictures::class)->of($person)" />
    <span class="min-w-0 wrap-anywhere">
        <span class="block font-semibold">{{ $person->displayName() }}</span>
        @if ($latin = $person->latinName()) <span class="latin">{{ $latin }}</span> @endif
        @if ($note) <span class="block text-sm text-soft">{{ $note }}</span> @endif
    </span>
</a>
