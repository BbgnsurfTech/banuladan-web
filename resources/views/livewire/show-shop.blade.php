@php($seller = $shop->user)
<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <p class="app:hidden"><a class="back" href="{{ route('market') }}">{{ __('Back to the market') }}</a></p>
        <h1 class="mt-2 wrap-anywhere"><bdi>{{ $shop->name }}</bdi></h1>
        <p class="mt-2 text-lg">{{ $shop->trade->label() }}@if ($shop->town), <bdi>{{ $shop->town }}</bdi>@endif</p>
        <div class="mt-6 flex flex-wrap gap-3 empty:hidden">
            @if ($own)
                <a class="button" href="{{ route('market.edit', $shop) }}">{{ __('Change my advert') }}</a>
            @else
                @if ($link = $shop->whatsappLink()) <a class="button" href="{{ $link }}" target="_blank" rel="noopener noreferrer">{{ __('Write on WhatsApp') }}</a> @endif
                @if ($shop->phone) <a class="button-light" href="tel:+{{ App\Support\Phone::dial($shop->phone) }}">{{ __('Call') }}&nbsp;<bdi dir="ltr">{{ App\Support\Phone::show($shop->phone) }}</bdi></a> @endif
                <a class="button-light" href="#questions">{{ __('Ask a question') }}</a>
            @endif
        </div>
    </div>
</section>
<div class="mx-auto grid max-w-page items-start gap-10 px-4 py-10 lg:grid-cols-[minmax(0,1fr)_23rem]">
<div class="min-w-0 space-y-12">
    @if ($shop->stopped_at)
        <div class="card border-clay!">
            <p class="font-semibold">{{ __('This advert was taken down. Members do not see it.') }}</p>
            <p class="mt-1">{{ __('The reason:') }} <bdi>{{ $shop->stopped_because }}</bdi></p>
            @if ($own) <p class="mt-1">{{ __('Change what is wrong, then ask a custodian or administrator to put it back.') }}</p> @endif
        </div>
    @elseif (! $shop->open)
        <p class="note">{{ __('This advert is hidden. Members do not see it.') }}</p>
    @endif

    <section>
        @if ($shop->picture) <x-shop-picture :name="$shop->name" :picture="$shop->picture" :size="App\Support\Pictures::PAGE" :style="($shape = App\Support\Pictures::shape($shop->picture)) ? 'aspect-ratio: '.implode(' / ', $shape) : null" class="mb-6 max-h-96 rounded-xl" /> @endif
        <p class="max-w-2xl text-lg whitespace-pre-line wrap-anywhere" dir="auto">{{ $shop->about }}</p>
    </section>

    @if ($wares->isNotEmpty())
        <section>
            <h2>{{ __('What you can get here') }}</h2>
            <ul class="mt-4 grid gap-5 sm:grid-cols-2">
                @foreach ($wares as $ware)
                    <li class="flex flex-col card overflow-hidden p-0!" wire:key="ware-{{ $ware->id }}">
                        @if ($ware->picture) <a href="{{ route('picture', $ware->picture) }}" target="_blank" aria-label="{{ __('Larger picture of :name', ['name' => $ware->name]) }}"><x-shop-picture :name="$ware->name" :picture="$ware->picture" class="aspect-4/3" /></a> @endif
                        <div class="flex flex-1 flex-col p-4 wrap-anywhere">
                            <h3 class="text-lg font-semibold"><bdi>{{ $ware->name }}</bdi></h3>
                            <p class="text-sm text-soft">{{ $ware->kind === 'service' ? __('Service') : __('Product') }}</p>
                            @if ($ware->price) <p class="mt-1 font-semibold"><bdi>{{ $ware->price }}</bdi></p> @endif
                            @if ($ware->about) <p class="mt-2 whitespace-pre-line" dir="auto">{{ $ware->about }}</p> @endif
                            @if (! $own && $link = $shop->whatsappLink($ware)) <p class="mt-auto pt-2"><a class="link inline-flex min-h-11 items-center" href="{{ $link }}" target="_blank" rel="noopener noreferrer">{{ __('Ask about this on WhatsApp') }}</a></p> @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section id="praises">
        <h2>{{ __('Recommended by relatives') }}</h2>
        @if ($praises->isEmpty()) <p class="mt-2">{{ __('Nobody has recommended this seller yet. Did you buy here? Tell the family.') }}</p> @endif
        <ul class="mt-4 grid gap-4 sm:grid-cols-2">
            @foreach ($praises as $item)
                <li class="card flex flex-col wrap-anywhere" wire:key="praise-{{ $item->id }}">
                    <p class="whitespace-pre-line" dir="auto">{{ $item->words }}</p>
                    <div class="mt-auto flex items-center justify-between gap-3 pt-4">@if ($item->user->person && ! $item->user->person->concealed())<a href="{{ route('people.show', $item->user->person) }}"><x-seller :user="$item->user" /></a>@else<x-seller :user="$item->user" />@endif
                        @if ($cares || $item->user_id === auth()->id()) <button class="link min-h-11 cursor-pointer text-sm" wire:click="removePraise({{ $item->id }})" wire:confirm="{{ __('Remove this recommendation?') }}">{{ __('Remove') }}</button> @endif</div>
                </li>
            @endforeach
        </ul>
        @if (! $own && $shop->isShown())
            <form wire:submit="recommend" class="mt-6 max-w-2xl space-y-4">
                <x-textarea name="praise" :label="$recommends ? __('Your recommendation') : __('Did you buy here? Write what was good')" rows="2" wire:model="praise" maxlength="300" />
                <button class="button-plain">{{ $recommends ? __('Save') : __('Recommend this seller') }}</button>
                <p class="text-soft">{{ __('Every member reads it, with your name. If something went wrong, speak with the seller or a custodian.') }}</p>
            </form>
        @endif
    </section>

    <section id="questions">
        <h2>{{ __('Questions and answers') }}</h2>
        <p class="mt-1 text-soft">{{ __('Every member can read these.') }}</p>
        <ul class="mt-4 space-y-4">
            @foreach ($questions as $item)
                @php($person = $item->user->person)
                <li class="rounded-2xl bg-tint p-4 wrap-anywhere" wire:key="question-{{ $item->id }}">
                    <div class="flex items-start gap-3">
                        <x-face :name="$item->user->shownName()" :picture="$person ? app(App\Support\Pictures::class)->of($person) : null" />
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold">@if ($person && ! $person->concealed())<a class="link" href="{{ route('people.show', $person) }}">{{ $item->user->shownName() }}</a>@else<bdi>{{ $item->user->shownName() }}</bdi>@endif</p>
                            <p class="whitespace-pre-line" dir="auto">{{ $item->question }}</p>
                            @if ($item->answer)
                                <div class="mt-3 border-s-4 border-clay ps-4"><p class="font-semibold">{{ __('The seller') }}</p><p class="whitespace-pre-line" dir="auto">{{ $item->answer }}</p></div>
                            @elseif ($own)
                                <form wire:submit="reply({{ $item->id }})" class="mt-3 space-y-3">
                                    <x-textarea :name="'answer.'.$item->id" :label="__('Your answer')" rows="2" wire:model="answer.{{ $item->id }}" />
                                    <button class="button">{{ __('Send the answer') }}</button>
                                </form>
                            @endif
                            @if ($mayRemove($item)) <button class="link mt-1 min-h-11 cursor-pointer" wire:click="removeQuestion({{ $item->id }})" wire:confirm="{{ __('Remove this question and its answer?') }}">{{ __('Remove') }}</button> @endif
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
        @if ($questions->isEmpty()) <p>{{ __('Nobody has asked anything yet.') }}</p> @endif
        @if (! $own && $shop->isShown())
            <form wire:submit="ask" class="mt-6 max-w-2xl space-y-4">
                <x-textarea name="question" :label="__('Your question')" wire:model="question" />
                <button class="button">{{ __('Ask') }}</button>
            </form>
        @endif
        <p class="mt-3 empty:hidden">{{ $done }}</p>
    </section>
</div>
<div class="space-y-6">
    <section class="panel">
        <h2>{{ __('The seller') }}</h2>
        <div class="mt-4">
            @if ($seller->person && ! $seller->person->concealed())
                <x-person-link :person="$seller->person" :note="$relation ? __('Your :relative', ['relative' => $relation]) : null" />
            @else
                <p class="flex items-center gap-3"><x-face :name="$seller->shownName()" /> <span class="font-semibold"><bdi>{{ $seller->shownName() }}</bdi></span></p>
            @endif
        </div>
        <p class="mt-4 text-soft">{{ __('The site does not check adverts. Agree on the price and the delivery with the seller before you pay.') }}</p>
    </section>
    @if ($cares)
        <section class="card">
            <h2>{{ __('For custodians') }}</h2>
            @if ($shop->stopped_at)
                <button class="button-plain mt-4" wire:click="putBack">{{ __('Put it back in the market') }}</button>
            @else
                <form wire:submit="takeDown" class="mt-3 space-y-4">
                    <x-input name="reason" :label="__('Why should it go? The seller reads this.')" wire:model="reason" dir="auto" maxlength="250" />
                    <button class="button-plain">{{ __('Take this advert down') }}</button>
                </form>
            @endif
        </section>
    @endif
</div>
</div>
</div>
