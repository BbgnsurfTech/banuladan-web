@props(['person', 'title', 'text'])
<section {{ $attributes->class('card') }}>
    <h2>{{ $title }}</h2>
    <p class="mt-2">{{ $text }}</p>
    <p class="mt-4 flex flex-wrap gap-3"><a class="button-plain" download href="{{ route('branches.book', $person) }}">{{ __('Download the PDF') }}</a>
        <a class="button-plain" download href="{{ route('branches.book', [$person, 'large' => 1]) }}">{{ __('In large letters') }}</a></p>
    <p class="mt-3 text-sm text-soft">{{ __('It is in the language you are reading now. A big house takes a moment. Hidden names stay hidden in it.') }}</p>
</section>
