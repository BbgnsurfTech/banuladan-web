{{-- One job, education or skill. With "link", the name leads to everyone with the same. --}}
@props(['talent', 'link' => false])
<span {{ $attributes->class('block min-w-0 wrap-anywhere') }}>
    @if ($link)<a class="link font-semibold" href="{{ route('skills', ['skill' => $talent->name_key]) }}"><bdi>{{ $talent->name }}</bdi></a>@else<span class="font-semibold"><bdi>{{ $talent->name }}</bdi></span>@endif
    @if ($facts = $talent->facts()) <span class="block text-soft">@foreach ($facts as $fact)<bdi>{{ $fact }}</bdi>{{ $loop->last ? '' : ' · ' }}@endforeach</span> @endif
</span>
