<div class="pt-10 pb-6 md:pt-14">
    <div class="mx-auto max-w-page px-4">
        <h1>{{ __('Family tree') }}</h1>
        <div class="mt-4 max-w-xl">
            @if ($me)
                <p>{{ __('You are :name.', ['name' => $me->displayName()]) }}</p>
                <x-child-of :person="$me" :deep="true" />
            @endif
        </div>
        <div class="mt-5 flex flex-wrap items-end gap-3">
            <div class="w-full max-w-md"><livewire:person-picker wire:model.live="find" :label="__('Search all names')" key="find" /></div>
            @if ($me) <button class="button-plain" wire:click="showMe">{{ __('Show where I am') }}</button> @endif
        </div>
    </div>
    @if ($top)
        <div class="tree mt-6 hidden md:block" x-data="familyTree" tabindex="0" role="region" aria-label="{{ __('Family tree, scrolls sideways') }}">
            <div class="tree-columns" x-ref="columns" style="--columns: {{ count($columns) }}">
                <svg aria-hidden="true" wire:ignore><path x-ref="lines" fill="none" stroke="var(--color-clay)" stroke-width="1.5"/></svg>
                @foreach ($columns as $level => $column)
                    <div wire:key="column-{{ $level }}-{{ $open[$level - 1] ?? 0 }}">
                        <h2>{{ $column['title'] }}</h2>
                        <ul>
                            @foreach ($column['people'] as $person)
                                <x-node :$person :$marked :open="($open[$level] ?? null) === $person->id && $person->children_count > 0" :parent="$open[$level - 1] ?? null" wire:key="node-{{ $level }}-{{ $person->id }}" />
                            @endforeach
                        </ul>
                        @if ($column['people']->isEmpty())
                            <p class="text-sm text-soft">{{ $column['after'] ? __('No children are recorded.') : __('Choose a name in the column before this one.') }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
        <div class="mx-auto max-w-page px-4">
            <ul class="mt-6 md:hidden"><x-branch :person="$top" :$children :$open :$marked :path="[]" /></ul>
            <p class="mt-4 text-sm text-soft">{{ __('Press a name to see the children. Press the number or the dot to open that person\'s page.') }}</p>
            @if (config('family.through')) <p class="mt-2 text-sm text-soft"><span class="node mothers mb-0! inline-flex! px-2 py-0.5"><i class="half"></i></span> {{ __('With this mark: belongs to the family through the mother. Without it: through the father, or not known yet.') }}</p> @endif
        </div>
    @else
        <p class="note mx-4 mt-6">{{ __('There are no names in the record yet.') }}</p>
    @endif
</div>
