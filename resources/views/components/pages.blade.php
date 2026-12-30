@props(['items'])
{{-- Page numbers for a list in a Livewire component: the first, the last, and those around the current one. --}}
@if ($items->hasPages())
    @php($here = $items->currentPage())
    @php($last = $items->lastPage())
    @php($numbers = collect([1, $here - 1, $here, $here + 1, $last])->filter(fn ($n) => $n >= 1 && $n <= $last)->unique()->values())
    <nav aria-label="{{ __('Pages of this list') }}" class="flex flex-wrap items-center gap-2">
        @if (! $items->onFirstPage()) <button type="button" class="button-plain px-4!" wire:click="previousPage">{{ __('Previous') }}</button> @endif
        @foreach ($numbers as $at => $number)
            @if ($at && $number - $numbers[$at - 1] > 1) <span aria-hidden="true">…</span> @endif
            <button type="button" wire:key="page-{{ $number }}" wire:click="gotoPage({{ $number }})" aria-label="{{ __('Page :page of :last', ['page' => $number, 'last' => $last]) }}" @if ($number === $here) aria-current="page" @endif
                class="min-h-11 min-w-11 cursor-pointer rounded-lg px-2 font-semibold text-link hover:bg-tint aria-[current=page]:bg-teal aria-[current=page]:text-white">{{ number_format($number) }}</button>
        @endforeach
        @if ($items->hasMorePages()) <button type="button" class="button-plain px-4!" wire:click="nextPage">{{ __('Next') }}</button> @endif
    </nav>
@endif
