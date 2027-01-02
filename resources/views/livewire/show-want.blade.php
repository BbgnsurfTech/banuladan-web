@php($writer = $want->user)
<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <p class="app:hidden"><a class="back" href="{{ route('market.wanted') }}">{{ __('Back to what relatives look for') }}</a></p>
        <p class="mt-2">{{ $want->trade->label() }}@if ($want->town), <bdi>{{ $want->town }}</bdi>@endif</p>
        <h1 class="mt-1 wrap-anywhere"><bdi>{{ $want->title }}</bdi></h1>
        <div class="mt-6 flex flex-wrap gap-3">
            @if ($own)
                @if (! $want->stopped_at && ($want->found_at || $want->isOver())) <button class="button" wire:click="searchAgain">{{ __('Look for it again') }}</button>
                @elseif ($want->isShown()) <button class="button" wire:click="found">{{ __('I have found it') }}</button> @endif
            @elseif ($want->isShown()) <a class="button" href="#offer">{{ __('I can help') }}</a> @endif
            @if ($want->isShown()) <a class="button-light" href="{{ $share }}" target="_blank" rel="noopener noreferrer">{{ __('Share on WhatsApp') }}</a> @endif
            @if ($own) <a class="button-light" href="{{ route('market.wanted.edit', $want) }}">{{ __('Change') }}</a> @endif
        </div>
    </div>
</section>
<div class="mx-auto grid max-w-page items-start gap-10 px-4 py-10 lg:grid-cols-[minmax(0,1fr)_23rem]">
<div class="min-w-0 space-y-10">
    @if ($want->stopped_at)
        <div class="card border-clay!">
            <p class="font-semibold">{{ __('This was taken down. Members do not see it.') }}</p>
            <p class="mt-1">{{ __('The reason:') }} <bdi>{{ $want->stopped_because }}</bdi></p>
        </div>
    @elseif ($want->found_at) <p class="note font-semibold">{{ __('This was found. Thank you to everyone who helped.') }}</p>
    @elseif ($want->isOver()) <p class="note font-semibold">{{ __('The time for this is over.') }}</p>
    @elseif ($want->ends_on) <p class="text-lg font-semibold">{{ __('Needed by :day', ['day' => $want->ends_on->format('d/m/Y')]) }}</p> @endif
    @if ($want->about) <p class="max-w-2xl text-lg whitespace-pre-line wrap-anywhere" dir="auto">{{ $want->about }}</p> @endif

    @if ($own)
        <section>
            <h2>{{ __('Offers: :count', ['count' => $count]) }}</h2>
            <p class="mt-1 text-soft">{{ __('Only you and the one who made an offer read it.') }}</p>
            @if ($offers->isEmpty()) <x-empty icon="requests" class="mt-4">{{ __('No offer yet. Share it on WhatsApp, so that more relatives see it.') }}</x-empty> @endif
            <ul class="mt-4 space-y-4">
                @foreach ($offers as $item)
                    <li wire:key="offer-{{ $item->id }}" @class(['card wrap-anywhere', 'border-frame!' => $item->chosen_at])>
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <x-seller :user="$item->user" />
                            @if ($item->chosen_at) <span class="rounded-full bg-teal px-3 py-1 text-sm font-semibold text-white">{{ __('You chose this') }}</span> @endif
                        </div>
                        <p class="mt-3 whitespace-pre-line" dir="auto">{{ $item->offer }}</p>
                        @if ($item->shop)
                            <p class="mt-3 flex flex-wrap items-center gap-x-5"><a class="link inline-flex min-h-11 items-center font-semibold" href="{{ route('market.show', $item->shop) }}"><bdi>{{ $item->shop->name }}</bdi></a>
                                @if ($link = $item->shop->whatsappLink()) <a class="link inline-flex min-h-11 items-center" href="{{ $link }}" target="_blank" rel="noopener noreferrer">{{ __('Write on WhatsApp') }}</a> @endif</p>
                            <x-praised :shop="$item->shop" />
                        @endif
                        @if ($item->answer) <div class="mt-3 border-s-4 border-clay ps-4"><p class="font-semibold">{{ __('Your answer') }}</p><p class="whitespace-pre-line" dir="auto">{{ $item->answer }}</p></div>
                        @else
                            <form wire:submit="reply({{ $item->id }})" class="mt-4 space-y-3">
                                <x-textarea :name="'answer.'.$item->id" :label="__('Your answer')" rows="2" wire:model="answer.{{ $item->id }}" />
                                <button class="button-plain">{{ __('Send the answer') }}</button>
                            </form>
                        @endif
                        @if (! $item->chosen_at && ! $want->stopped_at) <button class="button mt-4" wire:click="choose({{ $item->id }})" wire:confirm="{{ __('Choose this offer? Then it leaves the list, and the relative hears that you chose them.') }}">{{ __('Choose this offer') }}</button> @endif
                    </li>
                @endforeach
            </ul>
        </section>
        @if ($fits->isNotEmpty())
            <section>
                <h2>{{ __('Perhaps they have it already') }}</h2>
                <ul class="mt-4 grid gap-5 sm:grid-cols-2">@foreach ($fits as $shop) <li wire:key="fit-{{ $shop->id }}"><x-shop-card :$shop /></li> @endforeach</ul>
            </section>
        @endif
        <p><button type="button" class="link min-h-11 cursor-pointer" wire:click="delete" wire:confirm="{{ __('Delete this, with all offers?') }}">{{ __('Delete') }}</button></p>
    @else
        <section id="offer" class="panel">
            <h2>{{ $mine ? __('Your offer') : __('I can help') }}</h2>
            <p class="mt-1 text-soft">{{ __('Offers: :count', ['count' => $count]) }}. {{ __('Only the one who asked reads what you write here.') }}</p>
            @if ($mine?->chosen_at) <p class="note mt-4 font-semibold">{{ __('Your offer was chosen. Agree with each other on the price and the day.') }}</p> @endif
            @if ($mine?->answer) <div class="mt-4 border-s-4 border-clay ps-4 wrap-anywhere"><p class="font-semibold"><bdi>{{ $writer->shownName() }}</bdi></p><p class="whitespace-pre-line" dir="auto">{{ $mine->answer }}</p></div> @endif
            @if ($want->isShown())
                <form wire:submit="help" class="mt-4 space-y-4">
                    <x-textarea name="offer" :label="__('What can you offer, for how much, and how can they reach you?')" rows="4" wire:model="offer" maxlength="1000" required />
                    @if ($adverts) <x-select name="shop" :label="__('Your advert that goes with it')" :options="['' => __('None')] + $adverts" wire:model="shop" /> @endif
                    <div class="flex flex-wrap items-center gap-4"><button class="button">{{ $mine ? __('Save') : __('Send the offer') }}</button>
                        @if ($mine) <button type="button" class="link min-h-11 cursor-pointer" wire:click="withdraw" wire:confirm="{{ __('Take your offer back?') }}">{{ __('Take it back') }}</button> @endif</div>
                </form>
            @elseif ($mine) <p class="mt-4 whitespace-pre-line wrap-anywhere" dir="auto">{{ $mine->offer }}</p> @endif
        </section>
    @endif
</div>
<div class="space-y-6">
    @if (! $own) <section class="panel">
        <h2>{{ __('Who is looking for it') }}</h2>
        <div class="mt-4">
            @if ($writer->person && ! $writer->person->concealed()) <x-person-link :person="$writer->person" :note="($relation = auth()->user()->kinTo($writer)) ? __('Your :relative', ['relative' => $relation]) : null" />
            @else <x-seller :user="$writer" /> @endif
        </div>
        <p class="mt-4 text-soft">{{ __('The site does not check this. Agree on everything with each other before anyone pays.') }}</p>
    </section> @endif
    @if ($cares) <x-take-down :item="$want" /> @endif
</div>
</div>
</div>
