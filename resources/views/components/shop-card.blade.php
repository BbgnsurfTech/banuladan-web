@props(['shop'])
<a href="{{ route('market.show', $shop) }}" {{ $attributes->class('flex h-full flex-col overflow-hidden surface') }}>
    @php($picture = $shop->picture ?? $shop->wares->firstWhere('picture')?->picture)
    <x-shop-picture :name="$shop->name" :trade="$shop->trade" :$picture :class="$picture ? 'aspect-4/3' : 'aspect-5/2 sm:aspect-4/3'" />
    <span class="flex flex-1 flex-col p-4 wrap-anywhere">
        <span class="text-lg leading-snug font-semibold"><bdi>{{ $shop->name }}</bdi></span>
        <span class="text-sm text-soft">{{ $shop->trade->label() }}@if ($shop->town), <bdi>{{ $shop->town }}</bdi>@endif</span>
        @if ($shop->wares->isNotEmpty()) <span class="mt-2 line-clamp-2"><bdi>{{ $shop->wares->pluck('name')->take(4)->implode(', ') }}</bdi></span> @endif
        @if ($shop->relationLoaded('praises')) <x-praised :$shop class="mt-3" /> @endif
        <x-seller :user="$shop->user" class="mt-auto pt-4" />
    </span>
</a>
