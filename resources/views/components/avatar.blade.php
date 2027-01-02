@props(['person'])
{{-- Someone's picture in the tree, or a drawn figure. A hidden person gets the plain figure, which gives nothing away. --}}
@if ($picture = app(App\Support\Pictures::class)->of($person))
<img src="{{ $picture }}" alt="" width="64" height="64" loading="lazy" decoding="async" {{ $attributes->class('avatar shimmer object-cover') }}>
@else
<svg viewBox="0 0 48 48" aria-hidden="true" {{ $attributes->class('avatar') }}>{!! [
    'm' => '<path class="cloth" d="M4 50c0-11 8-16 20-16s20 5 20 16z"/><path class="skin" d="M20 28h8v7a4 4 0 0 1-8 0z"/><circle class="skin" cx="24" cy="21.500" r="8.500"/><path class="cap" d="M14.800 19.500 16 10.500c.2-1.700 3.600-3 8-3s7.800 1.300 8 3l1.200 9c-2.500-1.400-5.700-2-9.200-2s-6.700.6-9.200 2z"/>',
    'f' => '<path class="cloth" d="M4 50c0-10 8-15 20-15s20 5 20 15z"/><path class="cap" d="M24 6.500c-8.500 0-12.500 6-12.500 13.500 0 8-1.500 12.500-3.500 17 4 4 10 6 16 6s12-2 16-6c-2-4.500-3.500-9-3.500-17C36.500 12.500 32.500 6.500 24 6.500z"/><ellipse class="skin" cx="24" cy="21.500" rx="7.500" ry="8.800"/>',
][$person->concealed() ? '' : $person->sex] ?? '<path class="cloth" d="M4 50c0-11 8-16 20-16s20 5 20 16z"/><circle class="cloth" cx="24" cy="20" r="9.500"/>' !!}</svg>
@endif
