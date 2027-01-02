@php($family = ['family' => config('family.name')])
@php($light = 'inline-flex min-h-11 items-center rounded-lg border-2 border-white px-5 py-2 font-semibold hover:bg-white/10 app:rounded-full')
<x-page>
    <section class="hero">
        <div class="mx-auto max-w-page px-4 pt-10 md:pt-16">
            <div class="flex flex-col-reverse gap-8 md:flex-row md:items-center md:justify-between">
                <div>
                    <h1 class="display max-w-2xl text-4xl sm:text-5xl lg:text-6xl">{{ $front->text('title') ?? ($branches->count() > 1 ? __('One family, :count branches', ['count' => $branches->count()]) : __('The home of the :family family', $family)) }}</h1>
                    <p class="mt-5 max-w-xl text-lg">{{ $front->text('intro') ?? __('Find your name, see how you are related to everyone else, and help keep the record right for those who come after us.') }}</p>
                    <div class="mt-7 flex flex-wrap gap-3">
                        @if ($member)
                            <a href="{{ route('tree') }}" class="button">{{ __('Open the family tree') }}</a>
                            <a href="{{ route('people') }}" class="{{ $light }}">{{ __('Find a name') }}</a>
                            <a href="{{ route('related') }}" class="{{ $light }}">{{ __('Compare two relatives') }}</a>
                            @if (App\Support\Answerer::open()) <a href="{{ route('ask') }}" class="{{ $light }}">{{ __('Ask a question') }}</a> @endif
                        @elseif (auth()->check())
                            <a href="{{ route('waiting') }}" class="button">{{ __('See your request') }}</a>
                        @else
                            @if (config('family.joining')) <a href="{{ route('join') }}" class="button">{{ __('Ask to join') }}</a> @endif
                            <a href="{{ route('login') }}" class="{{ config('family.joining') ? $light : 'button' }}">{{ __('Sign in') }}</a>
                        @endif
                    </div>
                </div>
                <img src="{{ asset('brand/logo.webp') }}" srcset="{{ asset('brand/logo-medium.webp') }} 480w, {{ asset('brand/logo.webp') }} 800w" sizes="(min-width: 64rem) 19rem, (min-width: 48rem) 16rem, 9rem" alt="{{ __('Logo of the :family family', $family) }}" width="800" height="800" class="size-36 shrink-0 md:size-64 lg:size-76">
            </div>
        </div>
        @if ($branches->isNotEmpty())
            <div class="wall mx-auto mt-8 max-w-page md:px-4">
                @foreach ($branches as $branch)
                    @if ($member)
                        <a href="{{ route($branch->children_count ? 'branches.show' : 'people.show', $branch) }}" class="tower"><i></i><span>{{ $branch->displayName() }}</span></a>
                    @else
                        <div class="tower"><i></i><span>{{ $front->names($branch) ? $branch->displayName() : '' }}</span></div>
                    @endif
                @endforeach
            </div>
        @endif
    </section>
    <x-relief />
    @if ($branches->isNotEmpty())
        <div class="bg-brick pb-4 text-[#2a1207]"><p class="mx-auto max-w-page px-4">
            {{ $front->text('caption') ?? __('Each tower is one branch of the family.') }}
            {{ $member ? __('Choose one to open that branch.') : __('Members can open each one after signing in.') }}
        </p></div>
    @endif

    <div class="mx-auto max-w-page space-y-14 px-4 py-12 md:py-16">
        @if ($story = $front->story())
            <section>
                <h2 class="display">{{ $front->text('story_title') ?? __('The story of the family') }}</h2>
                @if ($intro = $front->text('story_intro')) <p class="mt-3 max-w-2xl">{{ $intro }}</p> @endif
                <ol class="steps">
                    @foreach ($story as $step) <li><h3>{{ $step['title'] }}</h3>{{ $step['text'] }}</li> @endforeach
                </ol>
            </section>
        @endif

        @if ($news->isNotEmpty())
            <section>
                <div class="flex flex-wrap items-center justify-between gap-x-6"><h2 class="display">{{ __('Family life') }}</h2><a class="link inline-flex min-h-11 items-center" href="{{ route('news') }}">{{ __('All news') }}</a></div>
                <ul class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">@foreach ($news as $post) <li><x-post-card :$post /></li> @endforeach</ul>
            </section>
        @endif

        @if ($member && $branches->isNotEmpty())
            @php($branches->load(['children' => fn ($q) => $q->withCount('children')]))
            <section>
                <div class="flex flex-wrap items-center justify-between gap-x-6"><h2 class="display">{{ __('Choose your family') }}</h2><a class="link inline-flex min-h-11 items-center" href="{{ route('branches') }}">{{ __('A page for each branch') }}</a></div>
                <p class="mt-3 max-w-2xl">{{ $front->text('choose_intro') ?? __('Start from one of the branches, then pick the house you come from.') }}</p>
                <div class="mt-5 grid items-start gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($branches as $branch)
                        @if ($branch->children_count)
                            <details name="branch" class="rounded-lg border border-line">
                                <summary class="min-h-11 cursor-pointer px-4 py-2.5 font-semibold">{{ $branch->displayName() }} <span class="ms-1 text-sm font-normal text-soft">{{ __('children recorded: :count', ['count' => $branch->children_count]) }}</span></summary>
                                <div class="flex flex-wrap gap-2 px-4 pb-4">
                                    @foreach ($branch->children as $house)
                                        <a href="{{ route($house->children_count ? 'branches.show' : 'people.show', $house) }}" class="inline-flex min-h-11 items-center rounded-lg border border-line px-3 py-1.5 hover:bg-tint">{{ $house->displayName() }}</a>
                                    @endforeach
                                </div>
                            </details>
                        @else
                            <a href="{{ route('people.show', $branch) }}" class="block min-h-11 rounded-lg border border-line px-4 py-2.5 font-semibold hover:bg-tint">{{ $branch->displayName() }} <span class="ms-1 text-sm font-normal text-soft">{{ __('no children recorded yet') }}</span></a>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif

        <div class="grid gap-10 md:grid-cols-2">
            @if ($names)
                <section>
                    <p class="display text-5xl sm:text-6xl">{{ number_format($names) }}</p>
                    <p class="mt-3 max-w-xl">{{ $front->text('count_note') ?? __('names recorded so far. Some houses have sent fuller lists than others, and every house can add to its own.') }}</p>
                </section>
            @endif
            <section>
                <h2 class="display">{{ __('What visitors see') }}</h2>
                <p class="mt-3 max-w-xl">{{ __('This page, and how to join. Names and details of living relatives stay inside, for confirmed members only.') }}</p>
            </section>
        </div>
    </div>

    <section class="bg-teal text-white">
        <div class="mx-auto max-w-page px-4 py-12 md:py-16">
            <h2 class="display">{{ __('How a relative joins') }}</h2>
            <ol class="steps">
                <li><h3>{{ __('Say who you are') }}</h3>{{ __('Open the invitation a relative sent you, or ask to join with the names of your parents.') }}</li>
                <li><h3>{{ __('Confirm your email') }}</h3>{{ __('Press the button in the message we send you.') }}</li>
                <li><h3>{{ __('Be recognised') }}</h3>{{ __('A custodian of the family confirms that it is really you.') }}</li>
                <li><h3>{{ __('Choose what shows') }}</h3>{{ __('Decide who sees your phone number, dates and other details.') }}</li>
            </ol>
        </div>
    </section>
</x-page>
