<div class="mx-auto max-w-6xl px-4 py-10 md:py-14">
    <h1>{{ __('Family record') }}</h1>
    <div class="mt-6 max-w-md">
        <label for="search" class="mb-1 block">{{ __('Search by name') }}</label>
        <input id="search" type="search" wire:model.live.debounce.300ms="search" class="field" autocomplete="off" placeholder="{{ __('For example: Aminu') }}">
    </div>
    <p class="mt-4 text-soft" role="status">{{ __('Names: :count', ['count' => number_format($people->total())]) }}</p>
    @if ($people->isEmpty())
        <p class="mt-4">{{ __('No one by that name. Try another spelling.') }}</p>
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
            @if (! $people->onFirstPage()) <button class="link min-h-11 cursor-pointer" wire:click="previousPage">{{ __('Previous') }}</button> @endif
            <span>{{ __('Page :page of :last', ['page' => $people->currentPage(), 'last' => $people->lastPage()]) }}</span>
            @if ($people->hasMorePages()) <button class="link min-h-11 cursor-pointer" wire:click="nextPage">{{ __('Next') }}</button> @endif
        </div>
    @endif
</div>
