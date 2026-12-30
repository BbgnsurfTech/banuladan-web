@props(['name', 'picture' => null])
@if ($picture)
    <img src="{{ route('picture', $picture) }}" alt="" loading="lazy" {{ $attributes->class('block w-full object-cover') }}>
@else
    <span aria-hidden="true" {{ $attributes->class('flex w-full items-center justify-center overflow-hidden bg-tint font-display text-6xl font-bold text-link') }}>{{ mb_strtoupper(mb_substr(trim($name), 0, 1)) }}</span>
@endif
