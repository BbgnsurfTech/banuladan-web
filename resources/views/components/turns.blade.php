{{-- To the page before and the next one of a long list. --}}
@props(['pages'])
@if ($pages->hasPages())
    <div class="mt-8 flex flex-wrap items-center gap-4">
        @if (! $pages->onFirstPage()) <button class="button-plain" wire:click="previousPage">{{ __('Previous') }}</button> @endif
        <span>{{ __('Page :page of :last', ['page' => $pages->currentPage(), 'last' => $pages->lastPage()]) }}</span>
        @if ($pages->hasMorePages()) <button class="button-plain" wire:click="nextPage">{{ __('Next') }}</button> @endif
    </div>
@endif
