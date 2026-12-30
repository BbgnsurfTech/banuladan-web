{!! $name ? __('Hello :name,', ['name' => $name]) : __('Hello,') !!}

{!! implode("\n\n", $lines) !!}
@if ($quote)

{!! $quote !!}

@endif
@if ($url)

{!! $button !!}:
{!! $url !!}
@endif

{!! __('This email comes from the website of the :family family.', ['family' => config('family.name')]) !!}
{!! route('home') !!}
