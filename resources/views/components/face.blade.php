@props(['name', 'big' => false])
@php($letters = collect(preg_split('/[^\p{L}\p{M}\'’]+/u', $name, -1, PREG_SPLIT_NO_EMPTY))->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1))))
{{-- One letter in Ajami, because Arabic letters would join into another word. --}}
<span aria-hidden="true" @class(['face', 'big' => $big])>{{ app()->getLocale() === 'ha-Arab' ? $letters->first() : $letters->take(2)->implode('') }}</span>
