@props(['post'])
@php($words = $post->words())
@php($writer = $post->user)
<a href="{{ route('news.show', $post) }}" {{ $attributes->class('flex h-full flex-col overflow-hidden rounded-xl border-[1.5px] border-line border-t-[6px] border-t-clay bg-page hover:border-frame hover:bg-tint') }}>
    @if ($post->picture) <img src="{{ route('picture', [$post->picture, App\Support\Pictures::CARD]) }}" alt="" loading="lazy" decoding="async" class="block aspect-4/3 w-full object-cover"> @endif
    <span class="flex flex-1 flex-col p-4 wrap-anywhere">
        <span class="text-sm font-semibold text-link">{{ $post->kind->label() }}@if ($post->for_house && $post->house) <span class="font-normal text-soft">{{ __('For the house of :name', ['name' => $post->house->displayName()]) }}</span>@endif</span>
        <span class="mt-1 text-lg leading-snug font-semibold" dir="auto">{{ $words['title'] }}</span>
        @if ($when = $post->whenText()) <span class="mt-1"><bdi>{{ $when }}</bdi>@if ($post->place), <bdi>{{ $post->place }}</bdi>@endif</span> @endif
        <span class="mt-2 line-clamp-3 text-soft" dir="auto">{{ $words['text'] }}</span>
        @if ($post->stopped_at) <span class="mt-2 font-semibold">{{ __('Taken down') }}</span> @endif
        <span class="mt-auto flex flex-wrap items-center gap-x-2 gap-y-1 pt-4 text-sm"><x-face :name="$writer->shownName()" :picture="$writer->person ? app(App\Support\Pictures::class)->of($writer->person) : null" class="size-8! text-xs" /> <bdi>{{ $writer->shownName() }}</bdi>
            <span class="text-soft">{{ $post->created_at->timezone(config('family.timezone'))->format('d/m/Y') }}</span>
            @if ($post->comments_count) <span class="ms-auto text-soft">{{ __('Messages: :count', ['count' => $post->comments_count]) }}</span> @endif</span>
    </span>
</a>
