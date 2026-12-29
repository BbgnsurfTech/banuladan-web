@props(['person', 'deep' => false])
{{-- Many relatives share a name, so the parent, and if asked the grandparent, tell them apart. --}}
@if ($parent = $person->parents->first())
    @php($grandparent = $deep ? $parent->parents->first() : null)
    <span class="block text-soft">{{ __(['m' => 'Son of :name', 'f' => 'Daughter of :name'][$person->sex] ?? 'Child of :name', ['name' => $parent->displayName()]) }}@if ($grandparent), {{ mb_lcfirst(__(['m' => 'Son of :name', 'f' => 'Daughter of :name'][$parent->sex] ?? 'Child of :name', ['name' => $grandparent->displayName()])) }}@endif</span>
@endif
