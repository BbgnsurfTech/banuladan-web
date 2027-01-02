{{-- One line in a list of pages, as on "More" and "My page". --}}
@props(['href', 'icon', 'count' => 0, 'note' => null])
<li><a href="{{ $href }}" {{ $attributes->class('flex min-h-14 items-center gap-3 px-4 py-2 hover:bg-tint active:bg-tint') }}>
    <span class="grid size-9 flex-none place-items-center rounded-xl bg-tint text-link"><x-icon :name="$icon" class="size-5!" /></span>
    <span class="min-w-0 flex-1">{{ $slot }} @if ($note) <span class="block text-sm text-soft">{{ $note }}</span> @endif</span>
    @if ($count) <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-hot px-1.5 font-sans text-xs font-bold text-white">{{ $count > 99 ? '99+' : $count }}</span> @endif
    <x-icon name="next" class="size-4! text-soft rtl:-scale-x-100" /></a></li>
