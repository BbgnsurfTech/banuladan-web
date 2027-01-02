@php($writer = $post->user)
@php($old = $post->kind === App\Enums\Occasion::Photograph)
<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <p class="app:hidden"><a class="inline-flex min-h-11 items-center underline underline-offset-4" href="{{ route('news') }}">{{ __('Back to Family life') }}</a></p>
        <p class="mt-2 font-semibold">{{ $post->kind->label() }}</p>
        <h1 class="mt-1 wrap-anywhere" dir="auto">{{ $words['title'] }}</h1>
        @if ($when = $post->whenText()) <p class="mt-3 text-lg"><bdi>{{ $when }}</bdi>@if ($post->place), <bdi>{{ $post->place }}</bdi>@endif</p>
        @elseif ($post->place) <p class="mt-3 text-lg"><bdi>{{ $post->place }}</bdi></p> @endif
        <div class="mt-6 flex flex-wrap gap-3">
            @if (! $post->stopped_at) <a class="button" href="{{ $share }}" target="_blank" rel="noopener noreferrer">{{ __('Share on WhatsApp') }}</a> @endif
            @if ($own)
                <a class="button-light" href="{{ route('news.edit', $post) }}">{{ __('Change my announcement') }}</a>
                <button type="button" class="button-light cursor-pointer" wire:click="delete" wire:confirm="{{ __('Delete this announcement with all its messages and replies?') }}">{{ __('Delete') }}</button>
            @endif
        </div>
    </div>
</section>
<x-relief />
<div class="mx-auto grid max-w-page items-start gap-10 px-4 py-10 lg:grid-cols-[minmax(0,1fr)_23rem]">
<div class="min-w-0 space-y-10">
    @if ($post->stopped_at)
        <div class="rounded-xl border-[1.5px] border-clay p-5">
            <p class="font-semibold">{{ __('This announcement was taken down. Relatives do not see it.') }}</p>
            <p class="mt-1">{{ __('The reason:') }} <bdi>{{ $post->stopped_because }}</bdi></p>
            @if ($own) <p class="mt-1">{{ __('Change what is wrong, then ask a custodian or administrator to put it back.') }}</p> @endif
        </div>
    @endif
    <section>
        @if ($post->picture) <a href="{{ route('picture', $post->picture) }}" target="_blank" aria-label="{{ __('Larger picture of :name', ['name' => $words['title']]) }}"><img src="{{ route('picture', [$post->picture, App\Support\Pictures::PAGE]) }}" alt="" class="mb-6 max-h-[36rem] max-w-full rounded-xl"></a> @endif
        <p class="max-w-2xl text-lg whitespace-pre-line wrap-anywhere" dir="auto">{{ $words['text'] }}</p>
    </section>

    @if ($people->isNotEmpty() || $names)
        <section>
            <h2>{{ $old ? __('Who is in it') : __('Who it is about') }}</h2>
            @if ($people->isNotEmpty())
                <ul class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach ($people as $person)
                        <li class="flex items-center gap-2" wire:key="person-{{ $person->id }}">
                            <div class="min-w-0 flex-1">@if ($person->concealed()) <span class="font-semibold">{{ $person->displayName() }}</span> @else <x-person-link :$person /> @endif</div>
                            @if ($mayUnname($person)) <button type="button" class="link min-h-11 cursor-pointer px-2" wire:click="removePerson({{ $person->id }})" wire:confirm="{{ __('Remove this name here?') }}">{{ __('Remove') }}</button> @endif
                        </li>
                    @endforeach
                </ul>
            @elseif ($old) <p class="mt-2">{{ __('Nobody is named yet. Do you recognise someone?') }}</p> @endif
            @if ($names)
                <div class="mt-5 max-w-md"><livewire:person-picker wire:model.live="who" :label="$old ? __('I know who this is') : __('Add a relative')" :key="'who-'.$people->count()" />
                    @error('who') <p class="error" role="alert">{{ $message }}</p> @enderror</div>
            @endif
        </section>
    @endif

    <section id="messages">
        <h2>{{ $old ? __('What relatives remember') : __('Good wishes and messages') }}</h2>
        <ul class="mt-4 space-y-4">
            @foreach ($comments as $item)
                @php($person = $item->user->person)
                <li class="rounded-lg bg-tint p-4 wrap-anywhere" wire:key="comment-{{ $item->id }}">
                    <div class="flex items-start gap-3">
                        <x-face :name="$item->user->shownName()" :picture="$person ? app(App\Support\Pictures::class)->of($person) : null" />
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold">@if ($person && ! $person->concealed())<a class="link" href="{{ route('people.show', $person) }}">{{ $item->user->shownName() }}</a>@else<bdi>{{ $item->user->shownName() }}</bdi>@endif <span class="text-sm font-normal text-soft">{{ $item->created_at->timezone(config('family.timezone'))->format('d/m/Y H:i') }}</span></p>
                            <p class="whitespace-pre-line" dir="auto">{{ $item->text }}</p>
                            @if ($mayRemove($item)) <button type="button" class="link mt-1 min-h-11 cursor-pointer" wire:click="removeComment({{ $item->id }})" wire:confirm="{{ __('Remove this message?') }}">{{ __('Remove') }}</button> @endif
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
        @if ($comments->isEmpty()) <p class="text-soft">{{ __('Nobody has written yet.') }}</p> @endif
        @if (! $post->stopped_at)
            <form wire:submit="speak" class="mt-6 max-w-2xl space-y-4">
                <x-textarea name="comment" :label="$old ? __('What do you remember?') : __('Your message')" wire:model="comment" maxlength="1000" />
                <button class="button">{{ __('Send') }}</button>
            </form>
        @endif
    </section>
</div>
<div class="space-y-6">
    @if ($post->replies)
        <section class="panel">
            <h2>{{ __('Who is coming') }}</h2>
            <p class="mt-3 text-lg"><strong>{{ __('People expected: :count', ['count' => $expected]) }}</strong></p>
            <p class="text-soft">{{ __('Maybe: :maybe. Cannot come: :no.', ['maybe' => $answers->where('coming', 'maybe')->count(), 'no' => $answers->where('coming', 'no')->count()]) }}</p>
            @if ($asks && ! $own)
                <div class="mt-5 space-y-3">
                    <p class="font-semibold">{{ __('Are you coming?') }}</p>
                    <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('Are you coming?') }}">
                        @foreach (['yes' => __('Yes'), 'maybe' => __('Maybe'), 'no' => __('No')] as $value => $text)
                            <button type="button" wire:click="answer('{{ $value }}')" aria-pressed="{{ $coming === $value ? 'true' : 'false' }}" class="min-h-11 cursor-pointer rounded-lg border-[1.5px] border-line px-5 font-semibold hover:bg-tint aria-pressed:border-teal aria-pressed:bg-teal aria-pressed:text-white">{{ $text }}</button>
                        @endforeach
                    </div>
                    <x-input name="guests" type="number" min="0" max="50" :label="__('How many people come with you?')" wire:model="guests" />
                    <p class="text-sm text-soft">{{ __('Write the number first, then press Yes. Only the hosts see who answered.') }}</p>
                </div>
            @elseif (! $asks) <p class="mt-3">{{ __('This is over, so no more replies are taken.') }}</p> @endif
            @if ($hosts && $answers->isNotEmpty())
                <ul class="mt-5 divide-y divide-line border-y border-line">
                    @foreach ($answers as $reply)
                        <li class="flex justify-between gap-3 py-2 wrap-anywhere" wire:key="reply-{{ $reply->id }}"><bdi>{{ $reply->user->shownName() }}</bdi>
                            <span class="flex-none">{{ ['yes' => __('Yes'), 'maybe' => __('Maybe'), 'no' => __('No')][$reply->coming] }}@if ($reply->guests) <bdi>+{{ $reply->guests }}</bdi>@endif</span></li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif
    <section class="card">
        <h2>{{ __('Shared by') }}</h2>
        <div class="mt-4">
            @if ($writer->person && ! $writer->person->concealed()) <x-person-link :person="$writer->person" />
            @else <p class="flex items-center gap-3"><x-face :name="$writer->shownName()" /> <span class="font-semibold"><bdi>{{ $writer->shownName() }}</bdi></span></p> @endif
        </div>
        <p class="mt-3 text-soft">{{ $post->created_at->timezone(config('family.timezone'))->format('d/m/Y') }}. {{ ! $post->for_house ? __('For the whole family.') : ($post->house ? __('For the house of :name', ['name' => $post->house->displayName()]).'.' : __('For one house.')) }}</p>
    </section>
    @if ($cares)
        <section class="card">
            <h2>{{ __('For custodians') }}</h2>
            @if ($post->stopped_at)
                <button type="button" class="button-plain mt-4" wire:click="putBack">{{ __('Put it back') }}</button>
            @else
                <form wire:submit="takeDown" class="mt-3 space-y-4">
                    <x-input name="reason" :label="__('Why should it go? The writer reads this.')" wire:model="reason" dir="auto" maxlength="250" />
                    <button class="button-plain">{{ __('Take this down') }}</button>
                </form>
            @endif
        </section>
    @endif
</div>
</div>
</div>
