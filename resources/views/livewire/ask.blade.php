@php($helper = App\Support\Assistant::name())
@php($says = ['csrf' => csrf_token(), 'calls' => 'hear', 'none' => __('No microphone was found on this device.'), 'refused' => __('The browser may not use the microphone. Allow it for this site in the settings of your browser, then try again.'),
    'broken' => __('The recording did not arrive. Please try again, or type it.')])
@php($bubble = 'rounded-3xl rounded-ee-md bg-teal px-4 py-2.5 text-lg text-white whitespace-pre-line wrap-anywhere')
@php($round = 'grid size-11 flex-none cursor-pointer place-items-center rounded-full')
@php($field = $panel ? 'helper-question' : 'question')
{{-- A chat: the conversation in the middle, oldest first, and the box for the question always at the bottom. The rest is in "chat" in resources/js/app.js.
     It is the page Ask, and with $panel it stands in the window of <x-helper>, where it scrolls by itself. --}}
<div @class(['flex flex-1 flex-col', 'min-h-0 overflow-y-auto overscroll-contain' => $panel]) x-data="chat(@js([__('Reading your question'), __('Looking for the names'), __('Following the family lines'), __('Checking parents and children'), __('Putting it into words')]))" x-on:chat-send="send()">
    <div class="mx-auto flex w-full max-w-3xl flex-1 flex-col px-4 pt-4 pb-6">
        <div class="flex items-center justify-end gap-3">
            @if (! $panel) <h1 class="min-w-0 flex-1 text-2xl!">{{ __('Ask :helper', ['helper' => $helper]) }}</h1> @endif
            @if ($turns) <button type="button" class="link min-h-11 cursor-pointer" wire:click="clear" x-show="! waiting">{{ __('New conversation') }}</button> @endif
        </div>

        @if (! $turns)
            <div class="my-auto py-6 text-center" x-show="! waiting">
                <x-helper-face class="mx-auto size-20" />
                <h2 class="mt-4 {{ $panel ? 'text-xl!' : 'text-2xl!' }} wrap-anywhere">{{ __('What would you like to know about the family?') }}</h2>
                <p class="mx-auto mt-2 max-w-md text-soft">{{ $hears ? __('Type or speak, in Hausa or English. Say the name of the father too, so that the right person is found.') : __('Write a name with the name of the father, so that the right person is found') }}</p>
                <div class="mx-auto mt-6 grid max-w-md gap-2.5" role="group" aria-label="{{ __('Examples') }}">
                    @foreach ($examples as $example)
                        <button type="button" class="flex min-h-13 cursor-pointer items-center gap-3 rounded-2xl border border-line bg-page px-4 py-2.5 text-start font-semibold shadow-sm hover:border-frame hover:bg-tint" @click="$wire.question = @js($example); send()"><span class="flex-1">{{ $example }}</span><x-icon name="next" class="size-5! text-link rtl:-scale-x-100" /></button>
                    @endforeach
                </div>
            </div>
        @endif

        <ol class="space-y-6 not-empty:mt-4 not-empty:mb-6" x-ref="talk">
            @foreach ($turns as $at => $turn)
                <li class="space-y-4" wire:key="turn-{{ $at }}-{{ md5($turn['question'].$turn['answer']) }}">
                    <div class="ms-auto w-fit max-w-[85%]"><h2 class="sr-only">{{ __('Your question') }}</h2><p class="{{ $bubble }}" dir="auto">{{ $turn['question'] }}</p></div>
                    <div class="card scroll-mt-20 scroll-mb-40 rounded-3xl! rounded-ss-md! p-4! sm:p-5!" data-answer>
                        <p class="mb-2 flex items-center gap-2 font-semibold text-link"><x-helper-face class="size-7" />{{ __(':helper, AI helper', ['helper' => $helper]) }}</p>
                        <p class="text-lg whitespace-pre-line wrap-anywhere" dir="auto" data-words>{{ $turn['answer'] }}</p>
                        <div data-after>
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
                            <div class="mt-2 flex items-center gap-3" x-data="keeper(@js($turn['answer']))"><button type="button" class="link min-h-11 cursor-pointer text-sm" x-on:click="copy">{{ __('Copy the answer') }}</button><span class="text-sm" role="status"><span x-show="copied" x-cloak>{{ __('Copied') }}</span></span></div>
                        </div>
                    </div>
                </li>
            @endforeach
        </ol>

        <div class="mt-4 space-y-4" x-show="waiting" x-cloak x-ref="waiting">
            <div class="ms-auto w-fit max-w-[85%]"><p class="{{ $bubble }}" dir="auto" x-text="asked"></p></div>
            <div class="card rounded-3xl! rounded-ss-md! p-4! sm:p-5!">
                <p class="mb-2 flex items-center gap-2 font-semibold text-link"><span class="teller-ring size-8! flex-none"><x-helper-face class="size-5.5" /></span>{{ __(':helper, AI helper', ['helper' => $helper]) }}</p>
                <span class="sr-only" role="status" x-text="waiting ? @js(__('Working on your question')) : ''"></span>
                <ul class="space-y-1 text-soft not-empty:mb-2"><template x-for="line in seen" :key="line"><li class="flex gap-2 wrap-anywhere"><span aria-hidden="true">✓</span><span x-text="line"></span></li></template></ul>
                <p class="flex items-center gap-3 font-semibold" aria-hidden="true"><span class="chat-word" :class="fading && 'opacity-0'" x-text="word"></span><span class="chat-dots"><i></i><i></i><i></i></span></p>
            </div>
        </div>
    </div>

    <div class="sticky bottom-0 z-10 border-t border-line bg-page px-4 pt-3 pb-[max(0.5rem,env(safe-area-inset-bottom))]">
        <form class="mx-auto max-w-3xl" x-on:submit.prevent="state === 'empty' && $dispatch('chat-send')" @helper-closed.window="state === 'recording' && cancel()"
            x-data="@if ($hears) dictation(@js(route('voices.part', 'TOKEN')), {{ App\Support\SpokenQuestion::LONGEST }}, @js($says)) @else { state: 'empty', can: false, wrong: '' } @endif">
            <label for="{{ $field }}" class="sr-only">{{ __('Your question') }}</label>
            @if ($spoken) <p class="mb-2 font-semibold" role="status" x-show="state === 'empty'">{{ __('Check the words, above all the names. Then press the arrow.') }}</p> @endif
            <p class="error mb-2" x-show="wrong" x-cloak role="alert" x-text="wrong"></p>
            <div class="flex items-end gap-1 rounded-[1.75rem] border-[1.5px] border-soft bg-page p-1 focus-within:border-frame focus-within:ring-2 focus-within:ring-clay" x-show="state === 'empty'">
                <textarea id="{{ $field }}" name="question" rows="1" class="max-h-40 min-h-11 min-w-0 flex-1 resize-none bg-transparent px-3 py-2 text-lg leading-7 outline-none [field-sizing:content]" dir="auto" maxlength="1000" enterkeyhint="send" wire:model="question" @keydown.enter="enter($event)"
                    x-effect="$wire.question; state; $nextTick(() => grow($el))" placeholder="{{ __('Your question') }}" @error('question') aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror></textarea>
                @if ($hears)
                    <button type="button" class="flex h-11 min-w-11 flex-none cursor-pointer items-center justify-center gap-1.5 rounded-full bg-tint px-2.5 font-semibold text-link disabled:opacity-50" x-show="can" x-on:click="record" :disabled="waiting" data-speak><x-icon name="voices" /><span class="max-[22rem]:sr-only" :class="$wire.question.trim() && 'sr-only'">{{ __('Speak') }}</span></button>
                @endif
                <button class="{{ $round }} bg-hot text-white transition disabled:opacity-50" :class="! $wire.question.trim() && 'opacity-50'" :disabled="waiting" data-ask><x-icon name="send" /><span class="sr-only">{{ __('Ask') }}</span></button>
            </div>
            @if ($hears)
                <div class="flex items-center gap-2 rounded-[1.75rem] border-[1.5px] border-hot bg-page p-1" x-show="state === 'recording'" x-cloak>
                    <button type="button" class="{{ $round }} text-soft hover:bg-tint" x-on:click="cancel"><x-icon name="close" /><span class="sr-only">{{ __('Cancel') }}</span></button>
                    <span class="sr-only" role="status" x-text="state === 'recording' ? @js(__('Recording')) : ''"></span>
                    <div class="flex h-8 min-w-0 flex-1 items-center justify-center gap-[3px] overflow-hidden" x-ref="bars" wire:ignore aria-hidden="true">@for ($n = 0; $n < 24; $n++)<i class="h-[12%] w-1 flex-none rounded-full bg-hot"></i>@endfor</div>
                    <bdi dir="ltr" class="text-lg font-semibold tabular-nums" role="timer" x-text="clock"></bdi>
                    <button type="button" class="button rounded-full!" x-on:click="stop">{{ __('I have finished') }}</button>
                </div>
                <p class="flex min-h-13 items-center justify-center gap-3 rounded-[1.75rem] border-[1.5px] border-line px-4 font-semibold" x-show="state === 'writing'" x-cloak role="status">{{ __(':helper is writing it down', ['helper' => $helper]) }}<span class="chat-dots" aria-hidden="true"><i></i><i></i><i></i></span></p>
            @endif
            @error('question') <p id="{{ $field }}-error" class="error">{{ $message }}</p> @enderror
            <button type="button" class="mx-auto mt-1 flex min-h-11 cursor-pointer flex-wrap items-center justify-center gap-x-1.5 text-sm text-soft" x-on:click="$refs.about.showModal()" aria-haspopup="dialog">{{ __(':helper is an outside AI and can be wrong.', ['helper' => $helper]) }} <span class="link">{{ __('Details') }}</span></button>
        </form>
    </div>

    <dialog x-ref="about" wire:ignore class="m-auto max-h-[85dvh] w-[min(32rem,calc(100vw-2rem))] overflow-y-auto rounded-2xl border-t-[6px] border-clay bg-page p-6 text-ink shadow-2xl backdrop:bg-black/40" aria-labelledby="about-title" x-on:click="$event.target === $el && $el.close()">
        <h2 id="about-title" tabindex="-1" autofocus class="outline-none">{{ __('About :helper', ['helper' => $helper]) }}</h2>
        <div class="mt-3 space-y-3">
            <p>{{ __(':helper is the AI helper of this site, not a relative. Ask in Hausa, English or Ajami. The site works out every relationship from the family record, and :helper puts the answer into words.', ['helper' => $helper]) }}</p>
            <p>{{ $service ? __('Your question, and the names and family links looked up for it, are sent to :service, an AI service outside this site. It gets no contact details, no dates and no hidden names.', ['service' => $service]) : __('Your question, and the names and family links looked up for it, are sent to an AI service outside this site. It gets no contact details, no dates and no hidden names.') }}</p>
            <p>{{ $hears ? __('When you speak, the sound goes to the same service, which writes it down. It is not kept on this site. Each time counts as one question of the day.') : __('To speak instead of typing, press the box and then the microphone on the keyboard of your phone.') }}</p>
            <p>{{ __('Answers can be wrong, and the record has gaps. Ask an elder about anything important.') }}</p>
        </div>
        <button type="button" class="button mt-5 w-full" x-on:click="$refs.about.close()">{{ __('Close') }}</button>
    </dialog>
</div>
