{{-- A small menu inside the menu on a wide screen. On a phone its pages stand in the list like the others. --}}
@props(['name', 'text', 'here', 'open' => false, 'count' => 0])
<div class="relative" x-data="{ more: false }" @click.outside="more = false" x-on:livewire:navigate.document="more = false" @keydown.escape="more = false">
    <button type="button" class="{{ $here }} hidden w-full cursor-pointer gap-1 nav:flex" @click="more = ! more" :aria-expanded="more" aria-expanded="false" aria-controls="{{ $name }}" @if ($open) aria-current="page" @endif>{{ $text }} <x-fresh :$count />
        <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></button>
    <div id="{{ $name }}" class="flex flex-col nav:absolute nav:start-0 nav:top-full nav:mt-2 nav:hidden nav:min-w-48 nav:rounded-lg nav:border nav:border-white/25 nav:bg-deep nav:p-1.5 nav:shadow-xl nav:data-[open=true]:flex" :data-open="more">{{ $slot }}</div>
</div>
