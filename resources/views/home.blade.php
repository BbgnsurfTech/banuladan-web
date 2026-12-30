<x-page>
    <section class="bg-teal text-white">
        <div class="mx-auto flex max-w-6xl flex-col-reverse gap-8 px-4 py-10 md:flex-row md:items-center md:justify-between md:py-20">
            <div>
                <h1 class="max-w-2xl sm:text-5xl">{{ __('The private home of the :family family', ['family' => config('family.name')]) }}</h1>
                <p class="mt-5 max-w-xl text-lg">{{ __('Find your name, see your parents, brothers, sisters and children, and help keep the record right for those who come after us.') }}</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    @auth
                        <a href="{{ route('tree') }}" class="button">{{ __('Open the family tree') }}</a>
                    @else
                        <a href="{{ route('login') }}" class="button">{{ __('Sign in') }}</a>
                        <a href="{{ route('join') }}" class="inline-flex min-h-11 items-center rounded-lg border border-white px-5 py-2 font-semibold hover:bg-white/10">{{ __('Ask to join') }}</a>
                    @endauth
                </div>
            </div>
            <img src="{{ asset('brand/logo.webp') }}" alt="{{ __('Logo of the :family family', ['family' => config('family.name')]) }}" width="800" height="800" class="size-40 shrink-0 md:size-72 lg:size-88">
        </div>
    </section>
    <section class="mx-auto max-w-6xl px-4 py-10">
        <h2>{{ __('Members only') }}</h2>
        <p class="mt-2 max-w-xl">{{ __("Relatives' names can only be seen after signing in.") }}</p>
    </section>
</x-page>
