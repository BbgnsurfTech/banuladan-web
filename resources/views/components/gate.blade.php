@props(['title'])
{{-- The pages before someone is let in: the family's sign on one side, the form on the other. --}}
<div class="grid flex-1 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
    <div class="hero flex flex-col">
        <div class="flex flex-1 items-center gap-5 px-4 py-6 sm:px-8 app:flex-col app:gap-3 app:pt-4 app:pb-8 app:text-center lg:flex-col lg:items-start lg:justify-center lg:gap-8 lg:px-14 lg:py-16">
            <img src="{{ asset('brand/logo.webp') }}" srcset="{{ asset('brand/logo-medium.webp') }} 480w, {{ asset('brand/logo.webp') }} 800w" sizes="(min-width: 64rem) 15rem, 7rem" alt="" width="800" height="800" class="size-20 sm:size-28 app:size-28 lg:size-60">
            <div>
                <p class="display text-2xl leading-tight sm:text-3xl lg:text-5xl">{{ __('The home of the :family family', ['family' => config('family.name')]) }}</p>
                <p class="mt-4 hidden max-w-md text-lg lg:block">{{ __('Find your name, see how you are related to everyone else, and help keep the record right for those who come after us.') }}</p>
            </div>
        </div>
        <x-relief />
    </div>
    <div class="px-4 py-8 sm:px-8 lg:px-14 lg:py-16">
        <div class="mx-auto max-w-xl lg:mx-0">
            <h1>{{ $title }}</h1>
            <div class="mt-6">{{ $slot }}</div>
            <x-languages class="mt-8 hidden! app:grid!" />
        </div>
    </div>
</div>
