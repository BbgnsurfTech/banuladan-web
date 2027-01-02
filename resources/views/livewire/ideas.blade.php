@php($helper = App\Support\Assistant::name())
@php($says = ['csrf' => csrf_token(), 'none' => __('No microphone was found on this device.'), 'refused' => __('The browser may not use the microphone. Allow it for this site in the settings of your browser, then try again.'),
    'broken' => __('The recording did not arrive. Please try again, or type it.')])
<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <h1>{{ __('Suggestions') }}</h1>
        <p class="mt-3 max-w-2xl text-lg">{{ __('What should this site do, or do better? Say it here. Everyone sees the suggestions, and can say that they want the same.') }}</p>
    </div>
</section>
<x-relief />
<div class="mx-auto max-w-page px-4 py-10">
    <form wire:submit="send" class="panel max-w-3xl space-y-5">
        <h2>{{ __('Your suggestion') }}</h2>
        <x-draft-note :from="$draftFrom" />
        @if ($hears)
            <div class="space-y-3 rounded-xl bg-tint p-4" x-data="dictation(@js(route('voices.part', 'TOKEN')), {{ App\Support\IdeaHelp::LONGEST }}, @js($says))">
                <p class="font-semibold">{{ __('Say it, and :helper writes it down', ['helper' => $helper]) }}</p>
                <div x-show="state === 'empty'" class="space-y-2">
                    <button type="button" class="button" x-show="can" x-on:click="record"><svg viewBox="0 0 24 24" class="me-2 size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5.500 11.500a6.500 6.500 0 0 0 13 0M12 18v3"/></svg>{{ __('Speak') }}</button>
                    <p class="text-soft" x-show="can">{{ __('In Hausa or English, for up to two minutes. :helper is an AI. The sound is sent to the company that runs it and is not kept here.', ['helper' => $helper]) }}</p>
                    <p x-show="! can" x-cloak>{{ __('This browser cannot record. Type your suggestion below.') }}</p>
                </div>
                <div x-show="state === 'recording'" x-cloak class="flex flex-wrap items-center gap-4">
                    <p class="flex items-center gap-3 text-2xl font-semibold" role="timer"><span aria-hidden="true" class="size-4 rounded-full bg-clay motion-safe:animate-pulse"></span><bdi dir="ltr" x-text="clock"></bdi><span class="sr-only">{{ __('Recording') }}</span></p>
                    <button type="button" class="button" x-on:click="stop">{{ __('I have finished') }}</button>
                    <button type="button" class="link min-h-11 cursor-pointer" x-on:click="cancel">{{ __('Cancel') }}</button>
                </div>
                <p x-show="state === 'writing'" x-cloak class="flex items-center gap-3 font-semibold" role="status">{{ __(':helper is writing it down', ['helper' => $helper]) }}<span class="chat-dots" aria-hidden="true"><i></i><i></i><i></i></span></p>
                <p class="error" x-show="wrong" x-cloak role="alert" x-text="wrong"></p>
            </div>
        @else
            <p class="text-soft">{{ __('To speak instead of typing, press the box and then the microphone on the keyboard of your phone.') }}</p>
        @endif
        <x-textarea name="text" :label="__('What would you like?')" rows="5" wire:model="text" maxlength="3000" :placeholder="__('For example: I would like to see all birthdays of this month on one page.')" />
        <x-input name="title" :label="__('In a few words (optional)')" wire:model="title" dir="auto" maxlength="120" />
        <x-tick :label="__('Members may see that this is from me')" :help="__('Without this, only the administrators see your name.')" wire:model="named" />
        <button class="button">{{ __('Send my suggestion') }}</button>
        <x-draft :parts="['title', 'text', 'named']" :kept="$draftFrom" />
    </form>

    <div class="mt-12 flex flex-wrap items-center justify-between gap-4">
        <h2>{{ __('What the family suggested') }}</h2>
        @if ($copy !== '')
            <div x-data="keeper(@js($copy))" wire:key="copy-{{ md5($copy) }}"><button type="button" class="button-plain" x-on:click="copy">{{ __('Copy the open suggestions') }}</button> <span role="status" x-show="copied" x-cloak>{{ __('Copied') }}</span></div>
        @endif
    </div>
    <div class="chips mt-4 flex flex-wrap gap-2" role="group" aria-label="{{ __('What to show') }}">
        @foreach ($counts as $which => [$words, $many])
            <button type="button" class="min-h-11 cursor-pointer rounded-lg border-[1.5px] border-line px-4 font-semibold hover:border-frame aria-pressed:border-teal aria-pressed:bg-teal aria-pressed:text-white" wire:click="show('{{ $which }}')" aria-pressed="{{ $list === $which ? 'true' : 'false' }}">{{ $words }} ({{ number_format($many) }})</button>
        @endforeach
    </div>
    @if ($ideas->isEmpty()) <p class="note mt-6 max-w-xl">{{ __('There is no suggestion here yet.') }}</p> @endif
    <ul class="mt-6 max-w-3xl space-y-5">
        @foreach ($ideas as $idea)
            @php($own = $idea->user_id === auth()->id())
            <li class="card" wire:key="idea-{{ $idea->id }}">
                <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                    <h3 class="text-xl font-semibold wrap-anywhere" dir="auto">{{ $idea->title }}</h3>
                    <span class="rounded-full border border-line px-3 py-0.5 text-sm font-semibold">{{ $idea->status->label() }}</span>
                </div>
                @if (rtrim($idea->title, '…') !== $idea->text) <p class="mt-2 whitespace-pre-line wrap-anywhere" dir="auto">{{ $idea->text }}</p> @endif
                <p class="mt-2 text-sm text-soft"><bdi>{{ $idea->writerFor(auth()->user()) ?? __('A member of the family') }}</bdi>, <bdi>{{ $idea->created_at->timezone(config('family.timezone'))->format('d/m/Y') }}</bdi>@if (! $idea->named && ($admin || $own)) ({{ __('the name is hidden from members') }})@endif</p>
                @if ($idea->answer)
                    <div class="mt-4 border-s-4 border-clay ps-4"><p class="font-semibold">{{ __('Answer of the administrators') }}</p><p class="whitespace-pre-line wrap-anywhere" dir="auto">{{ $idea->answer }}</p></div>
                @endif
                <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2">
                    @if (! $own) <button type="button" class="min-h-11 cursor-pointer rounded-lg border border-soft px-4 font-semibold text-link hover:bg-tint aria-pressed:border-teal aria-pressed:bg-teal aria-pressed:text-white" wire:click="want({{ $idea->id }})" aria-pressed="{{ $idea->wanted ? 'true' : 'false' }}">{{ __('I want this too') }}<span class="sr-only">: {{ $idea->title }}</span></button> @endif
                    <span>{{ __('Wanted by: :count', ['count' => number_format($idea->supporters_count + 1)]) }}</span>
                    @if ($admin && $answering !== $idea->id) <button type="button" class="link min-h-11 cursor-pointer" wire:click="startAnswer({{ $idea->id }})">{{ __('Answer') }}<span class="sr-only">: {{ $idea->title }}</span></button> @endif
                    @if ($own || $admin) <button type="button" class="link min-h-11 cursor-pointer" wire:click="remove({{ $idea->id }})" wire:confirm="{{ __('Delete this suggestion?') }}">{{ __('Delete') }}<span class="sr-only">: {{ $idea->title }}</span></button> @endif
                </div>
                @if ($admin && $answering === $idea->id)
                    <form wire:submit="saveAnswer" class="mt-4 space-y-4 border-t border-line pt-4">
                        <x-select name="status" :label="__('Where does it stand?')" :options="collect(App\Enums\IdeaStatus::cases())->mapWithKeys(fn ($one) => [$one->value => $one->label()])->all()" wire:model="status" />
                        <x-textarea name="answer" :label="__('Answer, for every member to read (optional)')" rows="3" wire:model="answer" maxlength="1000" />
                        <div class="flex flex-wrap items-center gap-x-5 gap-y-2"><button class="button">{{ __('Save') }}</button> <button type="button" class="link min-h-11 cursor-pointer" wire:click="$set('answering', null)">{{ __('Cancel') }}</button></div>
                        <p class="text-soft">{{ __('The writer gets an email about it.') }}</p>
                    </form>
                @endif
            </li>
        @endforeach
    </ul>
    <div class="mt-8"><x-pages :items="$ideas" /></div>
</div>
</div>
