@php($me = auth()->id())
<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <p class="app:hidden"><a class="inline-flex min-h-11 items-center underline underline-offset-4" href="{{ route('opportunities') }}">{{ __('Back to the opportunities') }}</a></p>
        <h1 class="mt-2">{{ __('Relatives who guide') }}</h1>
        <p class="mt-3 max-w-2xl text-lg">{{ __('Ask an experienced relative to guide you with school, work or a business. Only the two of you read what you write here.') }}</p>
    </div>
</section>
<x-relief />
<div class="mx-auto max-w-page space-y-12 px-4 py-10">
    @if ($open->isNotEmpty() || $over->isNotEmpty())
        <section id="mine">
            <h2>{{ __('My guidance') }}</h2>
            <ul class="mt-4 grid items-start gap-5 lg:grid-cols-2">
                @foreach ($open as $one)
                    @php($guides_me = $one->learner_id === $me)
                    @php($other = $guides_me ? $one->guide : $one->learner)
                    <li class="panel space-y-4 wrap-anywhere" wire:key="guidance-{{ $one->id }}">
                        <div><p class="mb-2 text-soft">{{ $guides_me ? __('Your guide') : ($one->status === 'waiting' ? __('Asks you to guide them') : __('You guide')) }}</p>
                            @if ($other->person && ! $other->person->concealed()) <x-person-link :person="$other->person" />
                            @else <p class="font-semibold"><bdi>{{ $other->shownName() }}</bdi></p> @endif</div>
                        <div><h3 class="font-semibold">{{ __('What help is wanted') }}</h3><p class="whitespace-pre-line" dir="auto">{{ $one->wish }}</p></div>
                        @if ($one->status === 'waiting' && $guides_me)
                            <p class="note">{{ __('Waiting for an answer.') }}</p>
                            <button type="button" class="link min-h-11 cursor-pointer" wire:click="takeBack({{ $one->id }})">{{ __('Take my request back') }}</button>
                        @elseif ($one->status === 'waiting')
                            <form wire:submit="decide({{ $one->id }}, true)" class="space-y-4">
                                <x-textarea :name="'answer.'.$one->id" :label="__('Your answer: how and when can they reach you?')" rows="3" wire:model="answer.{{ $one->id }}" maxlength="1000" />
                                <div class="flex flex-wrap items-center gap-4"><button class="button">{{ __('Yes, I will guide them') }}</button>
                                    <button type="button" class="button-plain" wire:click="decide({{ $one->id }}, false)" wire:confirm="{{ __('Say no to this request?') }}">{{ __('Not now') }}</button></div>
                            </form>
                        @else
                            <div><h3 class="font-semibold">{{ __('How to reach each other') }}</h3><p class="whitespace-pre-line" dir="auto">{{ $one->answer }}</p></div>
                            <div>
                                <h3 class="font-semibold">{{ __('What we will do') }}</h3>
                                <ul class="mt-1 divide-y divide-line">
                                    @foreach ($one->steps as $item)
                                        <li class="flex items-center gap-3" wire:key="step-{{ $item->id }}">
                                            <label class="flex min-h-11 flex-1 items-center gap-3"><input type="checkbox" class="size-5 shrink-0" wire:click="tick({{ $one->id }}, {{ $item->id }})" @checked($item->done_at)> <bdi @class(['text-soft line-through' => $item->done_at])>{{ $item->text }}</bdi></label>
                                            <button type="button" class="link min-h-11 cursor-pointer" wire:click="removeStep({{ $one->id }}, {{ $item->id }})">{{ __('Remove') }}<span class="sr-only"> {{ $item->text }}</span></button>
                                        </li>
                                    @endforeach
                                </ul>
                                <form wire:submit="addStep({{ $one->id }})" class="mt-3 flex flex-wrap items-end gap-3">
                                    <div class="min-w-52 flex-1"><x-input :name="'step.'.$one->id" :label="__('Next step')" wire:model="step.{{ $one->id }}" dir="auto" maxlength="200" :placeholder="__('For example: write the first page of the CV')" /></div>
                                    <button class="button-plain">{{ __('Add it') }}</button>
                                </form>
                            </div>
                            <button type="button" class="link min-h-11 cursor-pointer" wire:click="finish({{ $one->id }})" wire:confirm="{{ __('Finish this guidance? Both of you can still read it.') }}">{{ __('We are finished') }}</button>
                        @endif
                    </li>
                @endforeach
            </ul>
            @if ($over->isNotEmpty())
                <details class="mt-5" wire:ignore.self><summary class="link min-h-11 cursor-pointer py-2">{{ __('Earlier') }}</summary>
                    <ul class="mt-2 divide-y divide-line border-y border-line">
                        @foreach ($over as $one)
                            @php($other = $one->learner_id === $me ? $one->guide : $one->learner)
                            <li class="py-3 wrap-anywhere" wire:key="over-{{ $one->id }}"><p class="font-semibold"><bdi>{{ $other->shownName() }}</bdi></p>
                                <p>{{ $one->status === 'ended' ? __('Finished') : __('Not possible then') }}: <bdi>{{ $one->wish }}</bdi></p>
                                @if ($one->answer) <p class="text-soft"><bdi>{{ $one->answer }}</bdi></p> @endif</li>
                        @endforeach
                    </ul>
                    <p class="mt-2 text-soft">{{ __('These are deleted after :months months.', ['months' => App\Models\Guidance::MONTHS]) }}</p>
                </details>
            @endif
        </section>
    @endif

    @if ($chosen)
        <section class="panel max-w-2xl scroll-mt-24" id="ask" wire:key="ask-{{ $chosen->id }}" x-init="$nextTick(() => $el.scrollIntoView())">
            <h2>{{ __('Ask :name to guide you', ['name' => $chosen->person->displayName()]) }}</h2>
            @if ($chosen->profile->advice) <p class="mt-2 text-soft">{{ __('Offers advice about:') }} <bdi>{{ $chosen->profile->advice }}</bdi></p> @endif
            <form wire:submit="ask" class="mt-4 space-y-4">
                <x-textarea name="wish" :label="__('What would you like help with, and for how long?')" rows="4" wire:model="wish" maxlength="1000" :placeholder="__('For example: I finish secondary school in June and want to study nursing. Can you help me choose and apply?')" />
                @if (auth()->user()->person?->name_hidden) <p class="note">{{ __('Your name is hidden, so write who you are.') }}</p> @endif
                <div class="flex flex-wrap items-center gap-4"><button class="button">{{ __('Send my request') }}</button>
                    <button type="button" class="link min-h-11 cursor-pointer" wire:click="choose('')">{{ __('Cancel') }}</button></div>
            </form>
        </section>
    @endif

    <section>
        <h2>{{ __('Find a guide') }}</h2>
        <div class="mt-4 grid gap-4 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
            <div>
                <label for="search" class="mb-1 block font-semibold">{{ __('What do you need help with, or whom do you look for?') }}</label>
                <input id="search" type="search" wire:model.live.debounce.300ms="search" class="field" autocomplete="off">
            </div>
            <x-select name="field" :label="__('Field')" :options="['' => __('All')] + App\Enums\Field::options()" wire:model.live="field" />
        </div>
        <p class="mt-5 text-soft" role="status">{{ __('People: :count', ['count' => number_format($guides->total())]) }}</p>
        @if ($guides->isEmpty()) <p class="note mt-4 max-w-xl">{{ $filtered ? __('Nobody like that yet. Try another word, or choose All.') : __('Nobody offers to guide yet. Could you be the first?') }}</p> @endif
        <ul class="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($guides as $user)
                <li class="flex h-full flex-col rounded-xl border-[1.5px] border-line p-4 wrap-anywhere" wire:key="guide-{{ $user->id }}">
                    <div><x-person-link :person="$user->person" /></div>
                    @if ($user->profile->advice) <p class="mt-3 font-semibold"><bdi>{{ $user->profile->advice }}</bdi></p> @endif
                    <div class="mt-3 space-y-2 empty:hidden">@foreach (($talents[$user->id] ?? collect())->take(2) as $talent) <x-talent :$talent /> @endforeach</div>
                    <p class="mt-auto pt-4"><button type="button" class="button-plain" wire:click="choose('{{ $user->person->record_no }}')">{{ __('Ask for guidance') }}<span class="sr-only"> {{ $user->person->displayName() }}</span></button></p>
                </li>
            @endforeach
        </ul>
        @if ($guides->hasPages())
            <div class="mt-8 flex flex-wrap items-center gap-4">
                @if (! $guides->onFirstPage()) <button class="button-plain" wire:click="previousPage">{{ __('Previous') }}</button> @endif
                <span>{{ __('Page :page of :last', ['page' => $guides->currentPage(), 'last' => $guides->lastPage()]) }}</span>
                @if ($guides->hasMorePages()) <button class="button-plain" wire:click="nextPage">{{ __('Next') }}</button> @endif
            </div>
        @endif
    </section>

    <section class="rounded-xl bg-tint p-5">
        <h2>{{ __('Can you guide someone?') }}</h2>
        <p class="mt-1 max-w-2xl">{{ $advises ? __('You offer advice, so relatives can ask you here. You say yes or no each time.') : __('Tick “Relatives may ask me for advice” on My page and write what about. You say yes or no each time.') }}</p>
        <p class="mt-3"><a class="button-plain" href="{{ route('me') }}#work">{{ $advises ? __('Change what I offer') : __('Offer my advice') }}</a></p>
    </section>
</div>
</div>
