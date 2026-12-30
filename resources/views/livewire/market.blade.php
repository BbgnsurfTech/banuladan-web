<div>
<section class="hero">
    <div class="mx-auto flex max-w-page flex-col gap-6 px-4 py-8 md:flex-row md:items-end md:justify-between md:py-12">
        <div>
            <h1>{{ __('Family market') }}</h1>
            <p class="mt-3 max-w-2xl text-lg">{{ __('See what your relatives sell and do, and buy from them first. You deal with the seller directly. Nothing is paid on this site.') }}</p>
        </div>
        <a class="button flex-none self-start md:self-auto" href="{{ route('market.new') }}">{{ __('Place an advert') }}</a>
    </div>
</section>
<x-relief />
<div class="mx-auto max-w-page px-4 py-10">
    @if ($mine->isNotEmpty())
        <section class="mb-10">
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

    <div class="grid gap-4 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)]">
        <div>
            <label for="search" class="mb-1 block font-semibold">{{ __('What are you looking for?') }}</label>
            <input id="search" type="search" wire:model.live.debounce.300ms="search" class="field" autocomplete="off" placeholder="{{ __('For example rice, tailor or a town') }}">
        </div>
        <x-select name="trade" :label="__('Kind of business')" :options="['' => __('All')] + App\Enums\Trade::options()" wire:model.live="trade" />
        <x-select name="kind" :label="__('Products or services')" :options="['' => __('Both'), 'product' => __('Products'), 'service' => __('Services')]" wire:model.live="kind" />
    </div>
    <p class="mt-5 text-soft" role="status">{{ __('Adverts: :count', ['count' => number_format($shops->total())]) }}</p>
    @if ($shops->isEmpty())
        <p class="note mt-4 max-w-xl">{{ $search !== '' || $trade !== '' || $kind !== '' ? __('Nothing like that yet. Try another word, or choose All.') : __('The market is still empty. Be the first to show what you sell or do.') }}</p>
    @endif
    <ul class="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($shops as $shop) <li wire:key="{{ $shop->id }}"><x-shop-card :$shop /></li> @endforeach
    </ul>
    @if ($shops->hasPages())
        <div class="mt-8 flex flex-wrap items-center gap-4">
            @if (! $shops->onFirstPage()) <button class="button-plain" wire:click="previousPage">{{ __('Previous') }}</button> @endif
            <span>{{ __('Page :page of :last', ['page' => $shops->currentPage(), 'last' => $shops->lastPage()]) }}</span>
            @if ($shops->hasMorePages()) <button class="button-plain" wire:click="nextPage">{{ __('Next') }}</button> @endif
        </div>
    @endif

    @if ($stopped->isNotEmpty())
        <section class="mt-12">
            <h2>{{ __('Taken down') }}</h2>
            <p class="mt-1 text-soft">{{ __('Only the seller and those who look after the seller\'s house see these.') }}</p>
            <ul class="mt-3 divide-y divide-line border-y border-line">
                @foreach ($stopped as $shop)
                    <li class="py-2" wire:key="stopped-{{ $shop->id }}"><a class="link font-semibold" href="{{ route('market.show', $shop) }}"><bdi>{{ $shop->name }}</bdi></a> <span class="block text-soft"><bdi>{{ $shop->stopped_because }}</bdi></span></li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
</div>
