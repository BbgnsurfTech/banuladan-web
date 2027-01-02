{{-- What was taken down, for those who look after it. Each row: the address, the name and the reason. --}}
@props(['rows'])
@if (count($rows))
    <section class="mt-12">
        <h2>{{ __('Taken down') }}</h2>
        {{ $slot }}
        <ul class="mt-3 divide-y divide-line border-y border-line">
            @foreach ($rows as [$url, $name, $reason])
                <li class="py-2"><a class="link font-semibold" href="{{ $url }}"><bdi>{{ $name }}</bdi></a> <span class="block text-soft"><bdi>{{ $reason }}</bdi></span></li>
            @endforeach
        </ul>
    </section>
@endif
