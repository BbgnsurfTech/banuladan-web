{{-- A small menu inside the menu on a wide screen. On a narrow one its pages stand in the list like the others. --}}
@props(['name', 'button', 'here' => false, 'end' => false, 'wide' => false])
<div class="relative" x-data="{ more: false }" @click.outside="more = false" @focusout="if ($event.relatedTarget && ! $root.contains($event.relatedTarget)) more = false" x-on:livewire:navigate.document="more = false" @keydown.escape="if (more) { more = false; $refs.button.focus() }">
    <button type="button" x-ref="button" {{ $button->attributes->class('hidden cursor-pointer nav:flex') }} @click="more = ! more" :aria-expanded="more" aria-expanded="false" aria-controls="{{ $name }}" @if ($here) aria-current="true" @endif>{{ $button }}
        <svg viewBox="0 0 24 24" class="size-4! transition-transform" :class="more && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></button>
    <div id="{{ $name }}" @class(['menu-panel', 'nav:end-0' => $end, 'nav:start-0' => ! $end, 'nav:min-w-60' => ! $wide, 'nav:w-max nav:grid-cols-[repeat(2,minmax(14rem,auto))] nav:gap-x-3 nav:data-[open=true]:grid' => $wide]) :data-open="more">{{ $slot }}</div>
</div>
