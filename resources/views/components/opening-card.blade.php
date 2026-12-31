@props(['opening'])
<a href="{{ route('opportunities.show', $opening) }}" {{ $attributes->class('flex h-full flex-col rounded-xl border-[1.5px] border-line bg-page p-4 wrap-anywhere hover:border-frame hover:bg-tint') }}>
    <span class="text-sm font-semibold text-teal">{{ $opening->kind->label() }}</span>
    <span class="mt-1 text-lg leading-snug font-semibold"><bdi>{{ $opening->title }}</bdi></span>
    @if ($opening->host || $opening->town) <span class="text-soft"><bdi>{{ implode(', ', array_filter([$opening->host, $opening->town])) }}</bdi></span> @endif
    <span class="mt-2 line-clamp-3" dir="auto">{{ $opening->about }}</span>
    <span class="mt-auto pt-4 text-sm">@if ($opening->closes_on)<span class="font-semibold">{{ __('Last day: :day', ['day' => $opening->closes_on->format('d/m/Y')]) }}</span>@else{{ __('No last day given') }}@endif</span>
</a>
