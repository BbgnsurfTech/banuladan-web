<div>
<x-hero :title="__('Buy together')" :back="[route('market'), __('Back to the market')]" :intro="__('A cow, ten bags of rice, a whole roll of cloth: bought together, each pays less. The site counts who takes how much. Nothing is paid here.')">
    <a class="button" href="{{ route('market.together.new') }}">{{ __('Start buying together') }}</a>
</x-hero>
<x-market-tabs here="market.together" />
<div class="mx-auto max-w-page px-4 pt-6 pb-10">
    @if ($mine->isNotEmpty())
        <section class="mb-10">
            <h2>{{ __('Where I take part') }}</h2>
            <ul class="mt-3 divide-y divide-line border-y border-line">
                @foreach ($mine as $buy)
                    <li class="flex flex-wrap items-center gap-x-5 py-1" wire:key="mine-{{ $buy->id }}">
                        <a class="link flex min-h-11 items-center font-semibold" href="{{ route('market.together.show', $buy) }}"><bdi>{{ $buy->title }}</bdi></a>
                        <span class="min-w-40 flex-1 text-soft">{{ $buy->stopped_at ? __('Taken down') : ($buy->closed_at ? __('Closed') : ($buy->isOver() ? __('Over, no longer in the list') : ($buy->reached_at ? __('Enough relatives have joined') : __('Still missing: :count', ['count' => number_format($buy->missing())])))) }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
    @if ($buys->isEmpty())
        <x-empty icon="people">{{ __('Nothing is bought together now. Is there something that costs less when many buy it? Start it.') }}</x-empty>
    @endif
    <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($buys as $buy) <li wire:key="{{ $buy->id }}"><x-joint-card :$buy /></li> @endforeach
    </ul>
    <x-turns :pages="$buys" />
    <x-stopped :rows="$stopped->map(fn ($buy) => [route('market.together.show', $buy), $buy->title, $buy->stopped_because])->all()" />
</div>
</div>
