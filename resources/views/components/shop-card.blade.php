@props(['shop'])
@php($seller = $shop->user)
<a href="{{ route('market.show', $shop) }}" {{ $attributes->class('flex h-full flex-col overflow-hidden rounded-xl border-[1.5px] border-line bg-page hover:border-frame hover:bg-tint') }}>
    <x-shop-picture :name="$shop->name" :picture="$shop->picture ?? $shop->wares->firstWhere('picture')?->picture" class="aspect-4/3" />
    <span class="flex flex-1 flex-col p-4 wrap-anywhere">
        <span class="text-lg leading-snug font-semibold"><bdi>{{ $shop->name }}</bdi></span>
        <span class="text-sm text-soft">{{ $shop->trade->label() }}@if ($shop->town), <bdi>{{ $shop->town }}</bdi>@endif</span>
        @if ($shop->wares->isNotEmpty()) <span class="mt-2 line-clamp-2"><bdi>{{ $shop->wares->pluck('name')->take(4)->implode(', ') }}</bdi></span> @endif
        <span class="mt-auto flex items-center gap-2 pt-4 text-sm"><x-face :name="$seller->shownName()" :picture="$seller->person ? app(App\Support\Pictures::class)->of($seller->person) : null" class="size-8! text-xs" /> <bdi>{{ $seller->shownName() }}</bdi></span>
    </span>
</a>
