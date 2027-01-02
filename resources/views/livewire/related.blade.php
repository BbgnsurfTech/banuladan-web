@php($names = fn ($link) => collect($link['shared'])->map(fn ($id) => $people[$id]->displayName())->join(', ', ' '.__('and').' '))
@php($steps = fn ($count) => $count === 1 ? __('1 step') : __(':count steps', ['count' => $count]))
<div>
<x-hero :title="__('How are we related?')" />
<div class="mx-auto max-w-page px-4 py-10">
    <div class="grid max-w-4xl gap-4 sm:grid-cols-2">
        <livewire:person-picker wire:model.live="first" :label="__('First person')" key="first" />
        <livewire:person-picker wire:model.live="second" :label="__('Second person')" key="second" />
    </div>
    @if ($one && $two)
        <section class="mt-10" aria-live="polite" wire:key="{{ $one->id }}-{{ $two->id }}">
            @if ($one->is($two))
                <p class="note max-w-2xl text-lg">{{ __('These are the same record.') }}</p>
            @elseif (! $term)
                <p class="note max-w-2xl text-lg">{{ __('No link found in the record.') }} {{ __('A parent or a marriage may be missing.') }}</p>
            @else
                @php($link = $links[0] ?? null)
                @php($others = collect($links)->skip(1)->map(fn ($other, $i) => $other['up'] && $other['down'] ? __(':relative through :name', ['relative' => $terms[$i], 'name' => $names($other)]) : $terms[$i])->unique()->reject(fn ($text) => $text === $terms[0]))
                <p class="answer">{{ __(":other is :name's :relative", ['other' => $two->displayName(), 'name' => $one->displayName(), 'relative' => $term]) }}</p>
                <dl class="mt-4 grid max-w-2xl gap-x-3 gap-y-1 text-lg sm:grid-cols-[auto_1fr]">
                    @if ($link && ! $married && mb_strtolower(Str::before($term, ' (')) !== mb_strtolower($terms[0]))
                        <dt class="text-soft">{{ __('Exact English term') }}</dt><dd>{{ $terms[0] }}</dd>
                    @endif
                    <dt class="text-soft">{{ __('The other way round') }}</dt>
                    <dd>{{ __(":other is :name's :relative", ['other' => $one->displayName(), 'name' => $two->displayName(), 'relative' => $back]) }}</dd>
                </dl>
                @if ($link)
                    <p class="mt-4 max-w-2xl text-lg">
                        @if ($married) {{ __("By blood they are also related: :other is :name's :relative.", ['other' => $two->displayName(), 'name' => $one->displayName(), 'relative' => $terms[0]]) }} @endif
                        {{ $link['up'] && $link['down']
                            ? __('They share :shared, :up above :name and :down above :other.', ['shared' => $names($link), 'up' => $steps($link['up']), 'name' => $one->displayName(), 'down' => $steps($link['down']), 'other' => $two->displayName()])
                            : __('They are on the same direct line.') }}
                    </p>
                    @if ($gap)
                        @php([$elder, $younger, $peer] = array_map(fn ($id) => $people[$id]->displayName(), [$gap['elder'], $gap['younger'], $gap['peer']]))
                        <p class="mt-3 max-w-2xl text-lg">
                            {{ $gap['apart'] === 1 ? __(':elder is one generation above :younger.', ['elder' => $elder, 'younger' => $younger]) : __(':elder is :count generations above :younger.', ['elder' => $elder, 'younger' => $younger, 'count' => $gap['apart']]) }}
                            {{ __(":younger's :role, :peer, is :elder's :relative.", ['younger' => $younger, 'role' => $gap['role'], 'peer' => $peer, 'elder' => $elder, 'relative' => $gap['term']]) }}
                        </p>
                    @endif
                    @if ($others->isNotEmpty())
                        <p class="note mt-5 max-w-2xl">{{ __('Also related through another line: :lines.', ['lines' => $others->take(3)->join(app()->getLocale() === 'ha-Arab' ? '؛ ' : '; ')]) }}</p>
                    @endif
                    <x-descent :$link :$people :$places class="mt-8" />
                    @if (count($links) > 1)
                        <details class="mt-10 border-t border-line pt-4">
                            <summary class="min-h-11 cursor-pointer py-2.5 font-semibold text-link">{{ __('Show the other lines (:count)', ['count' => count($links) - 1]) }}</summary>
                            @foreach (array_slice($links, 1, null, true) as $i => $other)
                                <h2 class="mt-8 mb-4">{{ __('Another line: :relative', ['relative' => $terms[$i]]) }}</h2>
                                <x-descent :link="$other" :$people :$places />
                            @endforeach
                        </details>
                    @endif
                @endif
                <p class="mt-8 text-soft">{{ __('Worked out from the parents and marriages in the record. As more are added, more links can appear.') }}</p>
            @endif
        </section>
    @else
        <x-empty icon="related" class="mt-8">{{ __('Choose two people above to see how they are related.') }}</x-empty>
    @endif
</div>
</div>
