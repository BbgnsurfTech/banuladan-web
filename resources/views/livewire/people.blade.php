<div>
<x-hero :title="__('Names')" />
<div class="mx-auto max-w-page px-4 py-10">
    <div class="grid max-w-3xl gap-4 sm:grid-cols-[minmax(0,1fr)_16rem]">
      <div>
        <label for="search" class="mb-1 block font-semibold">{{ __('Search by name') }}</label>
        <input id="search" type="search" wire:model.live.debounce.300ms="search" class="field" autocomplete="off" placeholder="{{ __('Name, then a parent\'s name') }}">
      </div>
      @if (config('family.through')) <x-select name="through" :label="__('Belongs to the family')" :options="['' => __('Everyone'), 'father' => __('Through the father'), 'mother' => __('Through the mother'), 'unknown' => __('Not known yet')]" wire:model.live="through" /> @endif
    </div>
    @if ($through === 'unknown' && auth()->user()->decides() && config('family.through')) <p class="mt-4"><a class="link inline-flex min-h-11 items-center" href="{{ route('fathers') }}">{{ __('Fill in the fathers') }}</a></p> @endif
    <p class="mt-4 text-soft" role="status">{{ __('Names: :count', ['count' => number_format($people->total())]) }}</p>
    @if ($people->isEmpty())
        <x-empty icon="people" class="mt-4">{{ $search === '' ? __('Nobody here yet.') : __('No one by that name. Try another spelling.') }}</x-empty>
    @endif
    <ul class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($people as $person)
            @php($parent = $person->parents->first())
            @php($woman = $person->concealed() ? null : $women[$mothers[$person->id] ?? 0] ?? null)
            <li wire:key="{{ $person->id }}">
                <x-person-link :person="$person" :note="implode('. ', array_filter([$parent ? __(['m' => 'Son of :name', 'f' => 'Daughter of :name'][$person->sex] ?? 'Child of :name', ['name' => $parent->displayName()]) : null, $woman ? __('Through :name', ['name' => $woman->displayName()]) : null]))" />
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
</div>
