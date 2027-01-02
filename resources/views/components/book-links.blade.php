@props(['person'])
<p class="mt-4 flex flex-wrap gap-3"><a class="button-plain" download href="{{ route('branches.book', $person) }}">{{ __('Download the PDF') }}</a>
    <a class="button-plain" download href="{{ route('branches.book', [$person, 'large' => 1]) }}">{{ __('In large letters') }}</a></p>
