@php($asks = config('family.wants'))
<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-4">
            <div><h1>{{ __('Family market') }}</h1>
                <p class="mt-3 max-w-2xl text-lg">{{ __('Buy from your relatives first, ask the whole family for what you need, and buy together for less. Nothing is paid on this site.') }}</p></div>
            <a class="button-light flex-none" href="{{ route('market.new') }}">{{ __('Place an advert') }}</a>
        </div>
        <div class="mt-6 max-w-3xl">
            <label for="search" class="mb-1 block font-semibold">{{ __('What are you looking for?') }}</label>
            <div class="relative"><x-icon name="search" class="pointer-events-none absolute inset-y-0 start-4 my-auto text-soft" />
                <input id="search" type="search" wire:model.live.debounce.300ms="search" class="field min-h-14! rounded-full! border-transparent! ps-13! text-lg" autocomplete="off" placeholder="{{ __('For example rice, tailor or a town') }}"></div>
        </div>
    </div>
</section>
<x-market-tabs here="market" />
<div class="mx-auto max-w-page px-4 pt-6 pb-10">
    <x-trades :$trade />
    <div class="mt-4 flex flex-wrap items-center gap-3">
        <div role="group" aria-label="{{ __('Products or services') }}" class="segments">
            @foreach (['' => __('Both'), 'product' => __('Products'), 'service' => __('Services')] as $value => $text)
                <button type="button" class="segment" wire:click="$set('kind', '{{ $value }}')" aria-pressed="{{ $kind === $value ? 'true' : 'false' }}">{{ $text }}</button>
            @endforeach
        </div>
        <button type="button" class="option" wire:click="$toggle('praised')" aria-pressed="{{ $praised ? 'true' : 'false' }}">{{ __('Recommended by relatives') }}</button>
    </div>

    @if ($wants->isNotEmpty() || ($asks && ! $filtered && $shops->onFirstPage()))
        <section class="mt-10">
            <div class="flex flex-wrap items-baseline justify-between gap-x-6"><h2>{{ __('Relatives are looking for') }}</h2>
                @if ($wants->isNotEmpty()) <a class="link flex min-h-11 items-center" href="{{ route('market.wanted') }}">{{ __('See all') }}</a> @endif</div>
            <ul class="shelf mt-3">
                <li><a href="{{ route('market.wanted.new') }}" class="ask-tile"><span class="text-lg leading-snug font-semibold">{{ __('What do you need?') }}</span>
                    <span>{{ __('Say it once. The whole family reads it, and whoever sells it hears of it.') }}</span><span class="button mt-auto self-start">{{ __('Ask the family') }}</span></a></li>
                @foreach ($wants as $want) <li wire:key="want-{{ $want->id }}"><x-want-card :$want /></li> @endforeach
            </ul>
        </section>
    @endif

    @if ($buys->isNotEmpty())
        <section class="mt-10">
            <div class="flex flex-wrap items-baseline justify-between gap-x-6"><h2>{{ __('Buy together') }}</h2><a class="link flex min-h-11 items-center" href="{{ route('market.together') }}">{{ __('See all') }}</a></div>
            <ul class="shelf mt-3">
                @foreach ($buys as $buy) <li wire:key="buy-{{ $buy->id }}"><x-joint-card :$buy /></li> @endforeach
            </ul>
        </section>
    @endif

    <section class="mt-10">
        <h2>{{ __('Shops and services') }}</h2>
        <p class="mt-1 text-soft" role="status">{{ __('Adverts: :count', ['count' => number_format($shops->total())]) }}</p>
        @if ($shops->isEmpty())
            <x-empty icon="market" class="mt-4">{{ $filtered ? __('Nothing like that yet. Try another word, or choose another kind.') : __('The market is still empty. Be the first to show what you sell or do.') }}</x-empty>
        @endif
        <ul class="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($shops as $shop) <li wire:key="{{ $shop->id }}"><x-shop-card :$shop /></li> @endforeach
        </ul>
        <x-turns :pages="$shops" />
    </section>

    @if ($talents->isNotEmpty())
        <section class="mt-10">
            <h2>{{ __('They wrote that they can do it') }}</h2>
            <ul class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($talents as $talent) <li wire:key="talent-{{ $talent->id }}"><x-person-link :person="$talent->user->person" :note="$talent->name" /></li> @endforeach
            </ul>
        </section>
    @endif

    @if ($asks && trim($search) !== '')
        <section class="mt-10 flex flex-wrap items-center gap-x-6 gap-y-3 rounded-2xl bg-tint p-5 wrap-anywhere">
            <div class="min-w-60 flex-1"><h2>{{ __('Not what you meant?') }}</h2><p class="mt-1">{{ __('Ask the whole family for “:what”. Whoever has it makes you an offer.', ['what' => trim($search)]) }}</p></div>
            <a class="button" href="{{ route('market.wanted.new', ['what' => trim($search)]) }}">{{ __('Ask the family') }}</a>
        </section>
    @endif

    @if ($mine->isNotEmpty())
        <section class="mt-12">
            <h2>{{ __('My adverts') }}</h2>
            <ul class="mt-3 divide-y divide-line border-y border-line">
                @foreach ($mine as $shop)
                    <li class="flex flex-wrap items-center gap-x-5 py-1" wire:key="mine-{{ $shop->id }}">
                        <a class="link flex min-h-11 items-center font-semibold" href="{{ route('market.show', $shop) }}"><bdi>{{ $shop->name }}</bdi></a>
                        <span class="flex-1 text-soft">{{ $shop->stopped_at ? __('Taken down') : ($shop->open ? __('Members see it') : __('Hidden by you')) }}</span>
                        <a class="link flex min-h-11 items-center" href="{{ route('market.edit', $shop) }}">{{ __('Change') }}</a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <x-stopped :rows="$stopped->map(fn ($shop) => [route('market.show', $shop), $shop->name, $shop->stopped_because])->all()">
        <p class="mt-1 text-soft">{{ __('Only the seller and those who look after the seller\'s house see these.') }}</p>
    </x-stopped>
</div>
</div>
