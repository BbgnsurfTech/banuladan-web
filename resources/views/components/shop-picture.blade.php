@props(['name', 'picture' => null, 'size' => App\Support\Pictures::CARD])
@if ($picture)
    <img src="{{ route('picture', [$picture, $size]) }}" alt="" loading="lazy" decoding="async" {{ $attributes->class('block w-full object-cover') }}>
@else
    <span aria-hidden="true" {{ $attributes->class('flex w-full items-center justify-center overflow-hidden bg-tint font-display text-6xl font-bold text-link') }}>{{ mb_strtoupper(mb_substr(trim($name), 0, 1)) }}</span>
@endif
