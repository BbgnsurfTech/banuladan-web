<div>
<section class="hero">
    <div class="mx-auto flex max-w-page flex-col gap-6 px-4 py-8 md:flex-row md:items-end md:justify-between md:py-12">
        <div>
            <h1>{{ __('Records office') }}</h1>
            <p class="mt-3 max-w-2xl text-lg">{{ __('These parts of the record are not clear yet. If you know the history, or can ask an elder, write what you know. A custodian or administrator then puts the record right.') }}</p>
        </div>
        @if ($decides) <button type="button" class="button-light flex-none cursor-pointer self-start md:self-auto" wire:click="$toggle('asking')" aria-expanded="{{ $asking ? 'true' : 'false' }}">{{ __('Add a question') }}</button> @endif
    </div>
</section>
<x-relief />
<div class="mx-auto max-w-page px-4 py-10">
    @if ($asking && $decides)
        <form wire:submit="ask" class="panel mb-10 max-w-3xl space-y-5">
            <h2>{{ __('Add a question') }}</h2>
            <x-input name="new.question" :label="__('What do you want to know?')" wire:model="new.question" dir="auto" maxlength="250" />
            <x-textarea name="new.detail" :label="__('What is known, and why it is not clear')" rows="3" wire:model="new.detail" />
            <livewire:person-picker wire:model="about" :label="__('Who is it about?')" wire:key="about" />
            <x-textarea name="new.choices" :label="__('Answers to choose from, each on its own line. Leave it empty if people should answer in their own words.')" rows="3" wire:model="new.choices" />
            <div class="flex flex-wrap items-center gap-x-5 gap-y-2"><button class="button">{{ __('Put it in the records office') }}</button> <button type="button" class="link min-h-11 cursor-pointer" wire:click="$set('asking', false)">{{ __('Cancel') }}</button></div>
        </form>
    @endif

    @if (App\Support\Answerer::open())
        <div class="card mb-10 flex max-w-3xl flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div><h2 class="text-xl!">{{ __('Add a family list') }}</h2><p class="mt-1">{{ __('Paste or photograph a list of names. :helper reads it, and the site compares it with the record.', ['helper' => App\Support\Assistant::name()]) }}</p></div>
            <a class="button-plain flex-none self-start sm:self-auto" href="{{ route('list') }}">{{ __('Add a list') }}</a>
        </div>
    @endif

    <div class="max-w-3xl">
        <label for="search" class="mb-1 block font-semibold">{{ __('Look for a name in the questions') }}</label>
        <input id="search" type="search" wire:model.live.debounce.400ms="search" class="field" autocomplete="off" dir="auto">
    </div>
    <div class="chips mt-4 flex flex-wrap gap-2" role="group" aria-label="{{ __('What to show') }}">
        @foreach ($counts as $which => [$text, $count])
            <button type="button" class="min-h-11 cursor-pointer rounded-lg border-[1.5px] border-line px-4 font-semibold hover:border-frame aria-pressed:border-teal aria-pressed:bg-teal aria-pressed:text-white" wire:click="show('{{ $which }}')" aria-pressed="{{ $list === $which ? 'true' : 'false' }}">{{ $text }} ({{ number_format($count) }})</button>
        @endforeach
    </div>
    @if ($questions->isEmpty())
        <p class="note mt-6 max-w-xl">{{ trim($search) !== '' ? __('No question here has that name.') : ['open' => __('There are no open questions now.'), 'mine' => __('You have not answered a question yet.'), 'answered' => __('No open question has an answer yet.'), 'settled' => __('No question is settled yet.')][$list] }}</p>
    @endif

    <ul class="mt-6 max-w-3xl space-y-6">
        @foreach ($questions as $question)
            @php($words = $question->words())
            @php($title = App\Models\RecordQuestion::withNames($words['question'], $people))
            @php($own = $question->answers->firstWhere('user_id', auth()->id()))
            @php($settles = $decides && $question->settledBy(auth()->user()))
            <li class="card" wire:key="question-{{ $question->id }}" id="question-{{ $question->id }}" @if ($open === $question->id) x-data x-init="$nextTick(() => $el.getBoundingClientRect().top > innerHeight && $el.scrollIntoView())" @endif>
                <h2 class="text-xl! wrap-anywhere" dir="auto">{{ $title }}</h2>
                @if ($words['detail'] !== '') <p class="mt-2 wrap-anywhere" dir="auto">{{ App\Models\RecordQuestion::withNames($words['detail'], $people) }}</p> @endif
                @if ($question->people)
                    <ul class="mt-3 flex flex-wrap gap-2" aria-label="{{ __('People in this question') }}">
                        @foreach ($question->people as $no)
                            @continue(! isset($people[$no]))
                            <li>@if ($people[$no]->concealed()) <span class="inline-flex min-h-11 items-center rounded-full border border-line px-4">{{ $people[$no]->displayName() }}</span> @else <a class="inline-flex min-h-11 items-center rounded-full border border-line px-4 text-link hover:border-frame hover:bg-tint" href="{{ route('people.show', $people[$no]) }}"><bdi>{{ $people[$no]->displayName() }}</bdi></a> @endif</li>
                        @endforeach
                    </ul>
                @endif

                @if ($question->settled_at)
                    <div class="mt-4 border-s-4 border-clay ps-4"><p class="font-semibold">{{ __('What was decided') }}</p><p class="whitespace-pre-line wrap-anywhere" dir="auto">{{ $question->outcome }}</p>
                        <p class="text-sm text-soft"><bdi>{{ $question->settled_at->timezone(config('family.timezone'))->format('d/m/Y') }}</bdi></p></div>
                @else
                    @if ($words['choices'])
                        <div class="mt-4 flex flex-wrap gap-2" role="group" aria-label="{{ __('Your answer') }}">
                            @foreach ($words['choices'] as $at => $choice)
                                <button type="button" class="min-h-11 cursor-pointer rounded-lg border border-soft px-4 py-2 font-semibold text-link hover:bg-tint aria-pressed:border-teal aria-pressed:bg-teal aria-pressed:text-white" wire:click="choose({{ $question->id }}, {{ $at }})" aria-pressed="{{ $own?->choice === $at ? 'true' : 'false' }}" dir="auto">{{ $choice }}</button>
                            @endforeach
                        </div>
                    @endif
                    @if ($open === $question->id)
                        <form wire:submit="save" class="mt-5 space-y-4 border-t border-line pt-5" wire:key="form-{{ $question->id }}">
                            <x-draft-note :from="$draftFrom" />
                            <x-textarea name="note" :label="__('What do you know about this?')" rows="4" wire:model="note" maxlength="3000" />
                            <x-input name="heard_from" :label="__('Who told you, or how do you know? (optional)')" wire:model="heard_from" dir="auto" maxlength="120" />
                            <button class="button">{{ __('Save my answer') }}</button>
                            <x-draft :parts="['note', 'heard_from']" :kept="$draftFrom" cancel="shut" />
                        </form>
                    @else
                        @if ($own?->note)
                            <div class="mt-4 rounded-lg bg-tint p-4 wrap-anywhere"><p class="font-semibold">{{ __('Your answer') }}</p><p class="whitespace-pre-line" dir="auto">{{ $own->note }}</p>@if ($own->heard_from) <p class="text-sm text-soft">{{ __('From:') }} <bdi>{{ $own->heard_from }}</bdi></p> @endif</div>
                        @endif
                        <div class="mt-2 flex flex-wrap gap-x-6">
                            <button type="button" class="link min-h-11 cursor-pointer font-semibold" wire:click="write({{ $question->id }})">{{ $own?->note ? __('Change what I wrote') : __('Write what you know') }}<span class="sr-only">: {{ $title }}</span></button>
                            @if ($own) <button type="button" class="link min-h-11 cursor-pointer" wire:click="takeBack({{ $question->id }})" wire:confirm="{{ __('Remove your answer to this question?') }}">{{ __('Remove my answer') }}</button> @endif
                        </div>
                    @endif
                @endif

                @if ($decides && ($question->answers->isNotEmpty() || $settles))
                    <div class="mt-4 border-t border-line pt-4">
                        <h3 class="text-lg font-semibold empty:hidden">@if ($question->answers->isNotEmpty()){{ __('Answers: :count', ['count' => $question->answers->count()]) }}@endif</h3>
                        <ul class="divide-y divide-line">
                            @foreach ($question->answers as $answer)
                                <li class="py-3 wrap-anywhere" wire:key="answer-{{ $answer->id }}">
                                    <p><span class="font-semibold"><bdi>{{ $answer->user->shownName() }}</bdi></span>@if (isset($words['choices'][$answer->choice])): <bdi>{{ $words['choices'][$answer->choice] }}</bdi>@endif</p>
                                    @if ($answer->note) <p class="whitespace-pre-line" dir="auto">{{ $answer->note }}</p> @endif
                                    <p class="text-sm text-soft">@if ($answer->heard_from) {{ __('From:') }} <bdi>{{ $answer->heard_from }}</bdi>. @endif <bdi>{{ $answer->updated_at->timezone(config('family.timezone'))->format('d/m/Y') }}</bdi></p>
                                </li>
                            @endforeach
                        </ul>
                        @if ($settles && $question->settled_at)
                            <button type="button" class="button-plain" wire:click="reopen({{ $question->id }})">{{ __('Open this question again') }}</button>
                        @elseif ($settles && $settling === $question->id)
                            <form wire:submit="settle" class="mt-3 space-y-4">
                                <x-textarea name="outcome" :label="__('What is right? Every member can read this.')" rows="3" wire:model="outcome" maxlength="1000" />
                                <div class="flex flex-wrap items-center gap-x-5 gap-y-2"><button class="button">{{ __('Settle this question') }}</button> <button type="button" class="link min-h-11 cursor-pointer" wire:click="shut">{{ __('Cancel') }}</button></div>
                                <p class="text-soft">{{ __('The record does not change by itself. Open the person above, press "Suggest a correction", and then approve it in Requests.') }}</p>
                            </form>
                        @elseif ($settles)
                            <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
                                <button type="button" class="button-plain" wire:click="startSettling({{ $question->id }})">{{ __('Settle this question') }}</button>
                                @if ($question->answers->isEmpty()) <button type="button" class="link min-h-11 cursor-pointer" wire:click="remove({{ $question->id }})" wire:confirm="{{ __('Delete this question?') }}">{{ __('Delete this question') }}</button> @endif
                            </div>
                        @endif
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
    <div class="mt-8"><x-pages :items="$questions" /></div>
    <p class="mt-8 max-w-3xl text-soft">{{ __('Your answers are read by custodians, elders and administrators only. When a question is settled, every member can read what was decided.') }}</p>
</div>
</div>
