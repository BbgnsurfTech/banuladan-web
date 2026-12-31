@props(['claim'])
{{-- What someone who asks to join chose: a name in the record, and under it the names that are missing. --}}
<ul class="mt-2 space-y-2">
    <li><span class="text-lg font-semibold">{{ $claim->person->displayName() }}</span>
        @if ($latin = $claim->person->latinName()) <span class="latin">{{ $latin }}</span> @endif
        <x-child-of :person="$claim->person" :deep="true" /></li>
    @foreach ($claim->missing ?? [] as $level => $new)
        <li class="border-s-2 border-frame ps-3" style="margin-inline-start: {{ $level * 1.25 + 0.5 }}rem">
            <bdi class="font-semibold">{{ $new['name'] }}</bdi>
            <span class="block text-soft">{{ $new['sex'] === 'f' ? __('Daughter, not in the record yet') : __('Son, not in the record yet') }}</span>
        </li>
    @endforeach
</ul>
