<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <h1>{{ __('Ask about the family') }}</h1>
        <p class="mt-3 max-w-2xl text-lg">{{ __('Ask in Hausa, English or Ajami. The site looks in the family record and works out every relationship itself. An AI assistant only puts the answer into words.') }}</p>
    </div>
</section>
<x-relief />
<div class="mx-auto max-w-page px-4 py-10">
    <form wire:submit="ask" class="max-w-3xl space-y-4">
        <x-textarea name="question" :label="__('Your question')" rows="3" wire:model="question" maxlength="1000" :placeholder="__('Write a name with the name of the father, so that the right person is found')" />
        <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
            <button class="button" wire:loading.attr="disabled" wire:target="ask">{{ __('Ask') }}</button>
            @if ($turns) <button type="button" class="link min-h-11 cursor-pointer" wire:click="clear">{{ __('Clear this conversation') }}</button> @endif
        </div>
        @if (! $turns)
            <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('Examples') }}">
                @foreach ($examples as $example)
                    <button type="button" class="min-h-11 cursor-pointer rounded-lg border-[1.5px] border-line px-4 py-2 text-start hover:border-frame hover:bg-tint" @click="$wire.question = @js($example); $nextTick(() => document.getElementById('question').focus())">{{ $example }}</button>
                @endforeach
            </div>
        @endif
        <p class="text-soft">{{ $service ? __('Your question, and the names and family links looked up for it, are sent to :service, an AI service outside this site. It gets no contact details, no dates and no hidden names.', ['service' => $service]) : __('Your question, and the names and family links looked up for it, are sent to an AI service outside this site. It gets no contact details, no dates and no hidden names.') }} {{ __('Answers can be wrong, and the record has gaps. Ask an elder about anything important.') }}</p>
    </form>

    <ul class="mt-8 max-w-3xl space-y-6" aria-live="polite" x-data @answered.window="$nextTick(() => $el.firstElementChild?.scrollIntoView({ block: 'center' }))">
        @foreach (array_reverse($turns, true) as $at => $turn)
            <li class="card" wire:key="turn-{{ count($turns) - $at }}-{{ md5($turn['question']) }}">
                <h2 class="text-xl! wrap-anywhere" dir="auto">{{ $turn['question'] }}</h2>
                <p class="mt-3 text-lg whitespace-pre-line wrap-anywhere" dir="auto">{{ $turn['answer'] }}</p>
                @if ($turn['pairs'])
                    <div class="mt-4 border-s-4 border-clay ps-4">
                        <h3 class="text-base font-semibold">{{ __('Worked out by the site from the record') }}</h3>
                        <ul class="mt-1 space-y-1">
                            @foreach ($turn['pairs'] as [$a, $b])
                                @continue(! isset($people[$a], $people[$b]))
                                @php($term = $kinship->term($a, $b))
                                <li class="wrap-anywhere"><a class="link" href="{{ route('related', ['first' => $a, 'second' => $b]) }}">{{ $term ? __(":other is :name's :relative", ['other' => $people[$b]->displayName(), 'name' => $people[$a]->displayName(), 'relative' => $term]) : $people[$a]->displayName().', '.$people[$b]->displayName().': '.__('No link found in the record.') }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @php($shown = $people->only($turn['people'])->reject->concealed())
                @if ($shown->isNotEmpty())
                    <ul class="mt-4 flex flex-wrap gap-2" aria-label="{{ __('People in this answer') }}">
                        @foreach ($shown->take(10) as $person)
                            <li><a class="inline-flex min-h-11 items-center rounded-full border border-line px-4 text-link hover:border-frame hover:bg-tint" href="{{ route('people.show', $person) }}"><bdi>{{ $person->displayName() }}</bdi></a></li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ul>
</div>
</div>
