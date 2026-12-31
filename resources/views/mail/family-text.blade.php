{!! $name ? __('Hello :name,', ['name' => $name]) : __('Hello,') !!}

{!! implode("\n\n", $lines) !!}
@if ($quote)

{!! $quote !!}

@endif
@foreach ($sections as $section)

{!! $section['title'] !!}
@foreach ($section['rows'] as [$what, $about, $link])
- {!! $what !!}{!! $about ? ' ('.$about.')' : '' !!}
  {!! $link !!}
@endforeach
@if ($section['more'])
{!! __('And :count more', ['count' => $section['more']]) !!}: {!! $section['url'] !!}
@endif
@endforeach
@if ($url)

{!! $button !!}:
{!! $url !!}
@endif

{!! __('This email comes from the website of the :family family.', ['family' => config('family.name')]) !!}
{!! route('home') !!}
@if ($stop)

{!! __('Stop the weekly email') !!}: {!! $stop !!}
@endif
