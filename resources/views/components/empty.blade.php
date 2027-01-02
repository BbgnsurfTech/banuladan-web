{{-- A list without anything in it: what would stand here, and often how to begin. --}}
@props(['icon'])
<div {{ $attributes->class('empty-list') }}><span><x-icon :name="$icon" /></span><p>{{ $slot }}</p></div>
