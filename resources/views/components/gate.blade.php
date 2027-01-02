@props(['title', 'compact' => false])
{{-- The pages before someone is let in: the family's sign on one side, the form on the other.
     On a phone the form stands on a white wall with the pinnacles of a Hausa house, below the sign. "compact" keeps the sign small above a long form. --}}
<div class="gate grid flex-1 app:grid-rows-[auto_1fr] lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
    <div class="hero flex flex-col">
        <div @class(['flex flex-1 items-center gap-5 px-4 py-6 sm:px-8 lg:flex-col lg:items-start lg:justify-center lg:gap-8 lg:px-14 lg:py-16', 'app:flex-wrap app:justify-center app:gap-x-3 app:gap-y-4', 'app:flex-col app:text-center' => ! $compact])>
            <x-languages light class="hidden! w-full max-w-xs app:grid!" />
            <img src="{{ asset('brand/logo.webp') }}" srcset="{{ asset('brand/logo-medium.webp') }} 480w, {{ asset('brand/logo.webp') }} 800w" sizes="(min-width: 64rem) 15rem, 7rem" alt="" width="800" height="800" @class(['size-20 sm:size-28 lg:size-60', $compact ? 'app:size-11' : 'app:size-22 sm:app:size-28'])>
            <div>
                <p @class(['display text-2xl leading-tight text-balance sm:text-3xl lg:text-5xl', $compact ? 'app:text-base' : 'app:text-xl sm:app:text-2xl'])>{{ __('The home of the :family family', ['family' => config('family.name')]) }}</p>
                <p class="mt-4 hidden max-w-md text-lg lg:block">{{ __('Find your name, see how you are related to everyone else, and help keep the record right for those who come after us.') }}</p>
            </div>
        </div>
        <x-relief />
    </div>
    <div class="gate-wall px-4 py-8 sm:px-8 app:px-5 app:pt-6 app:pb-6 lg:px-14 lg:py-16">
        <div class="mx-auto max-w-xl app:max-w-md lg:mx-0">
            <h1>{{ $title }}</h1>
            <div class="mt-6 app:mt-4">{{ $slot }}</div>
        </div>
    </div>
</div>
