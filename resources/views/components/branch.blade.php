@props(['person', 'children', 'open', 'marked', 'path'])
@php($isOpen = in_array($person->id, $open, true) && $person->children_count && ! in_array($person->id, $path, true))
<x-node :$person :$marked :open="$isOpen" wire:key="branch-{{ implode('-', $path) }}-{{ $person->id }}" />
@if ($isOpen)
    <li wire:key="under-{{ implode('-', $path) }}-{{ $person->id }}">
        <ul class="ms-1 border-s-2 border-clay ps-2">
            @foreach ($children[$person->id] ?? [] as $child)
                <x-branch :person="$child" :$children :$open :$marked :path="[...$path, $person->id]" />
            @endforeach
        </ul>
    </li>
@endif
