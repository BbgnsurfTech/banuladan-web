{{-- The coloured top of a page: its name, one sentence, and what to do here. --}}
@props(['title', 'intro' => null, 'back' => null])
<section class="hero">
    <div class="mx-auto flex max-w-page flex-col gap-6 px-4 py-8 md:flex-row md:items-end md:justify-between md:py-12">
        <div>
            @if ($back) <p class="app:hidden"><a class="back" href="{{ $back[0] }}">{{ $back[1] }}</a></p> @endif
            <h1 @class(['mt-2' => $back])>{{ $title }}</h1>
            @if ($intro) <p class="mt-3 max-w-2xl text-lg">{{ $intro }}</p> @endif
        </div>
        @if ($slot->isNotEmpty()) <div class="flex flex-none flex-wrap gap-3">{{ $slot }}</div> @endif
    </div>
</section>
