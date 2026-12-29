<div class="mx-auto max-w-4xl px-4 py-10">
    <h1>{{ __('How are we related?') }}</h1>
    <p class="mt-3 max-w-xl">{{ __('Choose two people. The answer is worked out from the parents and marriages in the record.') }}</p>
    <div class="mt-6 grid gap-6 sm:grid-cols-2">
        <livewire:person-picker wire:model.live="first" :label="__('First person')" key="first" />
        <livewire:person-picker wire:model.live="second" :label="__('Second person')" key="second" />
    </div>
    @if ($one && $two)
        <section class="mt-8 space-y-6" aria-live="polite">
            @if ($one->is($two))
                <p class="note text-lg">{{ __('These are the same record.') }}</p>
            @elseif (! $term)
                <p class="note text-lg">{{ __('No link found in the record.') }} {{ __('A parent or a marriage may be missing.') }}</p>
            @else
                <p class="note text-xl font-semibold">{{ __(":other is :name's :relative", ['other' => $two->displayName(), 'name' => $one->displayName(), 'relative' => $term]) }}</p>
                @if ($married && $links) <p>{{ __('They are also related by blood.') }}</p> @endif
                @foreach ($links as $i => $link)
                    <div class="card" wire:key="{{ $one->id }}-{{ $two->id }}-{{ $i }}">
                        @if ($i || $married) <p class="mb-3 font-semibold">{{ __('Another line: :relative', ['relative' => $terms[$i]]) }}</p> @endif
                        <p class="text-soft">{{ $link['up'] && $link['down'] ? __('They share:') : __('They are on one direct line, starting from:') }}</p>
                        <div class="mt-2 flex flex-wrap gap-3">
                            @foreach ($link['shared'] as $id) <div class="min-w-48"><x-person-link :person="$people[$id]" /></div> @endforeach
                        </div>
                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            @foreach (['first', 'second'] as $side)
                                @if ($link[$side])
                                    <ol class="space-y-2 border-s-2 border-line ps-4">
                                        @foreach (array_reverse($link[$side]) as $id) <li><x-person-link :person="$people[$id]" /></li> @endforeach
                                    </ol>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endforeach
            @endif
        </section>
    @endif
</div>
