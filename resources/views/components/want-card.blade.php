@props(['want'])
<a href="{{ route('market.wanted.show', $want) }}" {{ $attributes->class('flex h-full flex-col surface p-4 wrap-anywhere') }}>
    <span class="flex items-start gap-3"><span class="grid size-11 flex-none place-items-center rounded-full bg-tint text-link"><x-trade-icon :trade="$want->trade" /></span>
        <span class="min-w-0"><span class="block text-lg leading-snug font-semibold"><bdi>{{ $want->title }}</bdi></span>
            <span class="block text-sm text-soft">{{ $want->trade->label() }}@if ($want->town), <bdi>{{ $want->town }}</bdi>@endif</span></span></span>
    @if ($want->about) <span class="mt-3 line-clamp-2" dir="auto">{{ $want->about }}</span> @endif
    <x-seller :user="$want->user" class="mt-auto pt-4" />
    <span class="mt-3 flex flex-wrap justify-between gap-x-4 border-t border-line pt-3 text-sm"><span class="font-semibold">{{ $want->offers->isEmpty() ? __('No offer yet') : __('Offers: :count', ['count' => $want->offers->count()]) }}</span>
        @if ($want->ends_on) <span>{{ __('Needed by :day', ['day' => $want->ends_on->format('d/m/Y')]) }}</span> @endif</span>
</a>
