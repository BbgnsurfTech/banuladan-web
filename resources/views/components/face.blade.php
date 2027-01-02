@props(['name', 'big' => false, 'picture' => null])
@if ($picture)
<img src="{{ $picture }}" alt="" width="96" height="96" loading="lazy" decoding="async" {{ $attributes->class(['face shimmer object-cover', 'big' => $big]) }}>
@else
@php($letters = collect(preg_split('/[^\p{L}\p{M}\'’]+/u', $name, -1, PREG_SPLIT_NO_EMPTY))->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1))))
{{-- One letter in Ajami, because Arabic letters would join into another word. --}}
<span aria-hidden="true" {{ $attributes->class(['face', 'big' => $big]) }}>{{ app()->getLocale() === 'ha-Arab' ? $letters->first() : $letters->take(2)->implode('') }}</span>
@endif
