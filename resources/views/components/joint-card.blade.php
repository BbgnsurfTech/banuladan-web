@props(['buy'])
<a href="{{ route('market.together.show', $buy) }}" {{ $attributes->class('flex h-full flex-col surface p-4 wrap-anywhere') }}>
    <span class="flex items-start gap-3"><span class="grid size-11 flex-none place-items-center rounded-full bg-tint text-link"><x-trade-icon :trade="$buy->trade" /></span>
        <span class="min-w-0"><span class="block text-lg leading-snug font-semibold"><bdi>{{ $buy->title }}</bdi></span>
            <span class="block"><bdi class="font-semibold">{{ App\Models\JointBuy::money($buy->price) }}</bdi> / <bdi>{{ $buy->unit }}</bdi></span>
            @if ($buy->cheaper()) <span class="mt-1 inline-block rounded-full bg-tint px-2.5 py-0.5 text-sm font-semibold text-link">{{ __('You save :amount', ['amount' => App\Models\JointBuy::money($buy->cheaper())]) }}</span> @endif</span></span>
    <x-slots :$buy class="mt-4" />
    <span class="mt-auto flex flex-wrap items-center justify-between gap-x-4 gap-y-2 pt-4"><x-seller :user="$buy->user" /> <span class="text-sm">{{ __('Last day: :day', ['day' => $buy->ends_on->format('d/m/Y')]) }}</span></span>
</a>
