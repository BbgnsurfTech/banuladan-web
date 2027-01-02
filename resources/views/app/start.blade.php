<x-page :title="__('Home')">
@php($open = App\Support\Pages::open())
<section class="hero">
    <div class="mx-auto max-w-page px-4 pt-3! pb-16! md:pt-10!">
        <div class="flex items-center gap-4">
            <x-face :name="$person?->displayName() ?? $user->name" :picture="$face" class="size-16! border-2 border-white/80 text-2xl" />
            <div class="min-w-0">
                <p>{{ __('Assalamu alaikum') }}</p>
                <h1 class="text-2xl! sm:text-4xl!"><bdi>{{ $person?->displayName() ?? $user->name }}</bdi></h1>
                @if ($person) <div class="[&_span]:text-white!"><x-child-of :$person /></div> @endif
            </div>
        </div>
    </div>
</section>
<div class="mx-auto max-w-page space-y-7 px-4 pt-0! pb-8">
    <form action="{{ route('people') }}" role="search" class="relative -mt-7 flex items-center rounded-2xl bg-page shadow-lg ring-1 ring-line focus-within:ring-2 focus-within:ring-clay" x-data @submit.prevent="Livewire.navigate($el.action + '?q=' + encodeURIComponent($el.q.value))">
        <x-icon name="search" class="ms-4 text-soft" />
        <label for="q" class="sr-only">{{ __('Search by name') }}</label>
        <input id="q" name="q" type="search" enterkeyhint="search" autocomplete="off" dir="auto" placeholder="{{ __('Name, then a parent\'s name') }}" class="min-h-14 w-full min-w-0 bg-transparent px-3 outline-none">
    </form>

    @unless ($person)
        <p class="note">{{ __('Your account is not joined to a name in the record.') }} <a class="link" href="{{ route('me') }}">{{ __('My page') }}</a></p>
    @endunless

    <x-notes-offer />

    @if ($waiting)
        <a href="{{ route('requests') }}" class="card flex items-center gap-3 py-3! active:bg-tint">
            <span class="grid size-11 flex-none place-items-center rounded-2xl bg-hot text-white"><x-icon name="requests" /></span>
            <span class="min-w-0 flex-1 font-semibold">{{ __('Requests that wait for you: :count', ['count' => $waiting]) }}</span>
            <x-icon name="next" class="size-5! text-soft rtl:-scale-x-100" />
        </a>
    @endif

    <x-my-book />

    <ul class="grid grid-cols-4 gap-x-2 gap-y-5 sm:grid-cols-8 lg:gap-3" aria-label="{{ __('What you can do here') }}">
        @foreach ($actions as [$icon, $href, $text])
            <li><a href="{{ $href }}" class="tile"><span><x-icon :name="$icon" class="size-7!" /></span>{{ $text }}</a></li>
        @endforeach
    </ul>

    @if ($coming->isNotEmpty())
        <section>
            <h2>{{ __('Coming up') }}</h2>
            <ul class="swipe mt-3">
                @foreach ($coming as $post)
                    <li><a href="{{ route('news.show', $post) }}" class="card flex h-full gap-3 p-4! active:bg-tint">
                        <span class="flex size-14 flex-none flex-col items-center justify-center rounded-2xl bg-brick leading-none text-[#2a1207]"><b class="text-xl">{{ $post->when()->format('d') }}</b><span class="mt-1 text-xs">{{ $post->when()->format('m/Y') }}</span></span>
                        <span class="min-w-0"><span class="block text-sm text-soft">{{ $post->kind->label() }}</span><span class="line-clamp-2 font-semibold" dir="auto">{{ $post->words()['title'] }}</span>
                            @if ($post->place) <span class="block truncate text-sm text-soft"><bdi>{{ $post->place }}</bdi></span> @endif</span>
                    </a></li>
                @endforeach
            </ul>
        </section>
    @endif

    @if (isset($open['news']))
        <section>
            <div class="flex items-center justify-between gap-3"><h2>{{ __('Family life') }}</h2><a class="link inline-flex min-h-11 items-center" href="{{ route('news') }}">{{ __('See all') }}<span class="sr-only"> {{ __('Family life') }}</span></a></div>
            @if ($news->isEmpty())
                <div class="card mt-2"><p>{{ __('No news yet. Be the first to share something with the family.') }}</p><a class="button-plain mt-3" href="{{ route('news.new') }}">{{ __('Share news') }}</a></div>
            @else
                <ul class="mt-2 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($news as $post) <li><x-post-card :$post /></li> @endforeach
                </ul>
            @endif
        </section>
    @endif
</div>
</x-page>
