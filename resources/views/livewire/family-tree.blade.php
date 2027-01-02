<div class="pb-6">
    <section class="hero">
        <div class="mx-auto max-w-page px-4 py-8 md:py-12">
            <h1>{{ __('Family tree') }}</h1>
            @if ($me) <div class="mt-3 text-lg [&_span]:text-white!"><p>{{ __('You are :name.', ['name' => $me->displayName()]) }}</p><x-child-of :person="$me" :deep="true" /></div> @endif
        </div>
    </section>
    <div class="mx-auto max-w-page px-4">
        <div class="mt-6 flex flex-wrap items-end gap-3">
            <div class="w-full max-w-md"><livewire:person-picker wire:model.live="find" :label="__('Search all names')" key="find" /></div>
            @if ($me) <button class="button-plain" wire:click="showMe">{{ __('Show where I am') }}</button> @endif
            @if ($top) <a class="button-plain" href="{{ route('tree.whole') }}"><x-icon name="whole" class="me-2 size-5!" />{{ config('family.tree_export') ? __('See it all, save or share') : __('See it all at a glance') }}</a> @endif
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
        <div class="tree-rows mt-6 md:hidden" x-data="familyRows" role="region" aria-label="{{ __('Family tree') }}">
            @foreach ($columns as $level => $column)
                @continue($column['people']->isEmpty())
                <section class="tree-row" wire:key="row-{{ $level }}-{{ $open[$level - 1] ?? 0 }}" x-data="{ all: false }" :data-all="all">
                    <h2 class="sr-only">{{ $column['title'] }}</h2>
                    @if ($column['after'])
                        <svg class="stem" aria-hidden="true" wire:ignore><path fill="none" stroke="var(--color-clay)" stroke-width="2"/></svg>
                        <div class="tree-family">
                            @if ($column['people']->count() > 4)
                                <button type="button" @click="all = ! all" x-text="all ? @js(__('Show in one row')) : @js($every = __('Show all :count', ['count' => $column['people']->count()]))">{{ $every }}</button>
                            @else
                                <span>{{ __('Children') }}: {{ $column['people']->count() }}</span>
                            @endif
                            <a href="{{ route('people.show', $column['after']) }}"><span class="truncate">{{ __('Page of :name', ['name' => $column['after']->displayName()]) }}</span><x-icon name="next" class="size-4! rtl:-scale-x-100" /></a>
                        </div>
                    @endif
                    <ul @click="all && $event.target.closest('button') && (all = false)">
                        @foreach ($column['people'] as $person)
                            <x-tree-face :$person :$marked :open="($open[$level] ?? null) === $person->id && $person->children_count > 0" wire:key="face-{{ $level }}-{{ $person->id }}" />
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
        <div class="mx-auto max-w-page px-4">
            <p class="mt-4 text-sm text-soft md:hidden">{{ __('Press a face to see the children, and slide a row sideways to see everyone in it. The number is how many children are recorded. Without a number, pressing opens the page of that person.') }}</p>
            <p class="mt-4 hidden text-sm text-soft md:block">{{ __('Press a name to see the children. Press the number or the dot to open that person\'s page.') }}</p>
            @if (config('family.through')) <p class="mt-2 text-sm text-soft"><span class="node mothers mb-0! inline-flex! px-2 py-0.5"><i class="half"></i></span> {{ __('With this mark: belongs to the family through the mother. Without it: through the father, or not known yet.') }}</p> @endif
        </div>
    @else
        <div class="mx-auto max-w-page px-4"><x-empty icon="tree" class="mt-6">{{ __('There are no names in the record yet.') }}</x-empty></div>
    @endif
</div>
