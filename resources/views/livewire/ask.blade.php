<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <h1>{{ __('Ask :helper', ['helper' => App\Support\Assistant::name()]) }}</h1>
        <p class="mt-3 max-w-2xl text-lg">{{ __(':helper is the AI helper of this site, not a relative. Ask in Hausa, English or Ajami. The site works out every relationship from the family record, and :helper puts the answer into words.', ['helper' => App\Support\Assistant::name()]) }}</p>
    </div>
</section>
<x-relief />
@php($bubble = 'rounded-2xl rounded-ee-md bg-teal px-4 py-3 text-lg text-white whitespace-pre-line wrap-anywhere')
{{-- The conversation, oldest first. The rest is in "chat" in resources/js/app.js. --}}
<div class="mx-auto max-w-page px-4 pt-8" x-data="chat(@js([__('Reading your question'), __('Looking for the names'), __('Following the family lines'), __('Checking parents and children'), __('Putting it into words')]))">
    <ol class="max-w-3xl space-y-6 not-empty:mb-8" x-ref="talk">
        @foreach ($turns as $at => $turn)
            <li class="space-y-4" wire:key="turn-{{ $at }}-{{ md5($turn['question'].$turn['answer']) }}">
                <div class="ms-auto w-fit max-w-[85%]"><h2 class="sr-only">{{ __('Your question') }}</h2><p class="{{ $bubble }}" dir="auto">{{ $turn['question'] }}</p></div>
                <div class="flex scroll-mb-32 items-start gap-3" data-answer>
                    <img src="{{ asset('brand/logo-small.webp') }}" alt="" width="40" height="40" class="size-10 flex-none max-sm:hidden">
                    <div class="card min-w-0 flex-1 rounded-ss-md!">
                <p class="mb-1 font-semibold text-teal">{{ __(':helper, AI helper', ['helper' => App\Support\Assistant::name()]) }}</p>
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
                </div>
                    </div>
                </div>
            </li>
        @endforeach
    </ol>
    <div class="mb-8 max-w-3xl space-y-4" x-show="waiting" x-cloak x-ref="waiting">
        <div class="ms-auto w-fit max-w-[85%]"><p class="{{ $bubble }}" dir="auto" x-text="asked"></p></div>
        <div class="flex items-start gap-3">
            <span class="teller-ring size-10! flex-none max-sm:hidden"><img src="{{ asset('brand/logo-small.webp') }}" alt="" width="32" height="32" class="size-8"></span>
            <div class="card min-w-0 flex-1 rounded-ss-md!">
                <span class="sr-only" role="status" x-text="waiting ? @js(__('Working on your question')) : ''"></span>
                <ul class="space-y-1 text-soft not-empty:mb-2"><template x-for="line in seen" :key="line"><li class="flex gap-2 wrap-anywhere"><span aria-hidden="true">✓</span><span x-text="line"></span></li></template></ul>
                <p class="flex items-center gap-3 font-semibold" aria-hidden="true"><span class="chat-word" :class="fading && 'opacity-0'" x-text="word"></span><span class="chat-dots"><i></i><i></i><i></i></span></p>
            </div>
        </div>
    </div>
    @if (! $turns)
        <div class="mb-6 flex max-w-3xl flex-wrap gap-2" role="group" aria-label="{{ __('Examples') }}" x-show="! waiting">
            @foreach ($examples as $example)
                <button type="button" class="min-h-11 cursor-pointer rounded-lg border-[1.5px] border-line px-4 py-2 text-start hover:border-frame hover:bg-tint" @click="$wire.question = @js($example); send()">{{ $example }}</button>
            @endforeach
        </div>
    @endif
    <form @submit.prevent="send()" class="sticky bottom-0 z-10 -mx-4 border-t border-line bg-page px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
        <div class="max-w-3xl">
            <label for="question" class="sr-only">{{ __('Your question') }}</label>
            <div class="flex items-end gap-2">
                <textarea id="question" name="question" rows="2" class="field max-h-40 min-w-0 flex-1 resize-none [field-sizing:content]" dir="auto" maxlength="1000" enterkeyhint="send" wire:model="question" x-ref="box" @keydown.enter="enter($event)"
                    placeholder="{{ __('Write a name with the name of the father, so that the right person is found') }}" @error('question') aria-invalid="true" aria-describedby="question-error" @enderror></textarea>
                <button class="button" :disabled="waiting" :class="waiting && 'opacity-50'">{{ __('Ask') }}</button>
            </div>
            @error('question') <p id="question-error" class="error">{{ $message }}</p> @enderror
        </div>
    </form>
    <div class="max-w-3xl pt-2 pb-10">
        @if ($turns) <button type="button" class="link min-h-11 cursor-pointer" wire:click="clear" x-show="! waiting">{{ __('Clear this conversation') }}</button> @endif
        <p class="text-soft">{{ $service ? __('Your question, and the names and family links looked up for it, are sent to :service, an AI service outside this site. It gets no contact details, no dates and no hidden names.', ['service' => $service]) : __('Your question, and the names and family links looked up for it, are sent to an AI service outside this site. It gets no contact details, no dates and no hidden names.') }} {{ __('Answers can be wrong, and the record has gaps. Ask an elder about anything important.') }}</p>
    </div>
</div>
</div>
