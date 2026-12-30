<div class="mx-auto max-w-page px-4 py-10 md:py-14">
    <h1>{{ __('Names') }}</h1>
    <div class="mt-6 max-w-xl">
        <label for="search" class="mb-1 block font-semibold">{{ __('Search by name') }}</label>
        <input id="search" type="search" wire:model.live.debounce.300ms="search" class="field" autocomplete="off" placeholder="{{ __('Name, then a parent\'s name') }}">
    </div>
    <p class="mt-4 text-soft" role="status">{{ __('Names: :count', ['count' => number_format($people->total())]) }}</p>
    @if ($people->isEmpty())
        <p class="note mt-4 max-w-xl">{{ __('No one by that name. Try another spelling.') }}</p>
    @endif
    <ul class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($people as $person)
            @php($parent = $person->parents->first())
            <li wire:key="{{ $person->id }}">
                <x-person-link :person="$person" :note="$parent ? __(['m' => 'Son of :name', 'f' => 'Daughter of :name'][$person->sex] ?? 'Child of :name', ['name' => $parent->displayName()]) : null" />
            </li>
        @endforeach
    </ul>
    @if ($people->hasPages())
        <div class="mt-8 flex flex-wrap items-center gap-4">
            @if (! $people->onFirstPage()) <button class="button-plain" wire:click="previousPage">{{ __('Previous') }}</button> @endif
            <span>{{ __('Page :page of :last', ['page' => $people->currentPage(), 'last' => $people->lastPage()]) }}</span>
            @if ($people->hasMorePages()) <button class="button-plain" wire:click="nextPage">{{ __('Next') }}</button> @endif
        </div>
    @endif
</div>
