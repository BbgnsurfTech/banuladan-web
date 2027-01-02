<div>
<x-hero :title="__('Relatives are looking for')" :back="[route('market'), __('Back to the market')]" :intro="__('Do you have it, can you do it, or do you know who can? Make an offer. Only the one who asked reads it.')">
    <a class="button" href="{{ route('market.wanted.new') }}">{{ __('Ask the family') }}</a>
</x-hero>
<x-market-tabs here="market.wanted" />
<div class="mx-auto max-w-page px-4 pt-6 pb-10">
    @if ($mine->isNotEmpty())
        <section class="mb-10">
            <h2>{{ __('What I am looking for') }}</h2>
            <ul class="mt-3 divide-y divide-line border-y border-line">
                @foreach ($mine as $want)
                    <li class="flex flex-wrap items-center gap-x-5 py-1" wire:key="mine-{{ $want->id }}">
                        <a class="link flex min-h-11 items-center font-semibold" href="{{ route('market.wanted.show', $want) }}"><bdi>{{ $want->title }}</bdi></a>
                        <span class="min-w-40 flex-1 text-soft">{{ $want->stopped_at ? __('Taken down') : ($want->found_at ? __('Found') : ($want->isOver() ? __('Over, no longer in the list') : __('Members see it'))) }}</span>
                        <span class="font-semibold">{{ __('Offers: :count', ['count' => $want->offers->count()]) }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
    <div class="grid gap-4 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <x-input name="search" type="search" :label="__('Look for something you can help with')" wire:model.live.debounce.300ms="search" dir="auto" autocomplete="off" />
        <x-select name="trade" :label="__('Kind of business')" :options="['' => __('All')] + App\Enums\Trade::options()" wire:model.live="trade" />
    </div>
    @if ($wants->isEmpty())
        <x-empty icon="market" class="mt-6">{{ $search !== '' || $trade !== '' ? __('Nothing like that yet. Try another word, or choose All.') : __('Nobody is looking for anything now. What do you need?') }}</x-empty>
    @endif
    <ul class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($wants as $want) <li wire:key="{{ $want->id }}"><x-want-card :$want /></li> @endforeach
    </ul>
    <x-turns :pages="$wants" />
    <x-stopped :rows="$stopped->map(fn ($want) => [route('market.wanted.show', $want), $want->title, $want->stopped_because])->all()" />
</div>
</div>
