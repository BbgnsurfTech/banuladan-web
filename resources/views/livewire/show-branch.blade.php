@php($name = $person->displayName())
<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <p class="app:hidden"><a class="inline-flex min-h-11 items-center underline underline-offset-4" href="{{ route('branches') }}">{{ __('All branches') }}</a>@foreach ($above as $head) <span aria-hidden="true" class="mx-1">/</span> <a class="inline-flex min-h-11 items-center underline underline-offset-4" href="{{ route('branches.show', $head) }}">{{ $head->displayName() }}</a>@endforeach</p>
        <p class="mt-2 font-semibold">{{ $isBranch ? __('Branch of the family') : __('House in the family') }}</p>
        <h1 class="mt-1 wrap-anywhere">{{ __('The house of :name', ['name' => $name]) }}</h1>
        @if ($latin = $person->latinName()) <span class="latin text-white!">{{ $latin }}</span> @endif
        <div class="mt-6 flex flex-wrap gap-3">
            <a class="button" href="{{ route('tree', ['show' => $person->record_no]) }}">{{ __('Show in the tree') }}</a>
            <a class="button-light" href="{{ route('people.show', $person) }}">{{ __('The page of :name', ['name' => $name]) }}</a>
            @if ($writes) <a class="button-light" href="{{ route('news.new', ['house' => $person->id]) }}">{{ __('Share news with this house') }}</a> @endif
        </div>
    </div>
</section>
<x-relief />
<div class="mx-auto grid max-w-page items-start gap-10 px-4 py-10 lg:grid-cols-[minmax(0,1fr)_23rem]">
<div class="min-w-0 space-y-12">
    <section>
        <h2>{{ __('Children') }}</h2>
        <ul class="mt-4 grid gap-4 sm:grid-cols-2">
            @foreach ($children as $child)
                <li wire:key="child-{{ $child->id }}">
                    @if ($child->children_count && ! $child->concealed())
                        <a href="{{ route('branches.show', $child) }}" class="flex h-full flex-col rounded-xl border-[1.5px] border-line bg-page px-4 py-3 hover:border-frame hover:bg-tint">
                            <span class="font-semibold wrap-anywhere">{{ $child->displayName() }}</span>
                            @if ($latin = $child->latinName()) <span class="latin">{{ $latin }}</span> @endif
                            <span class="text-sm text-soft">{{ __('Names in this house: :count', ['count' => number_format($sizes($child))]) }}</span>
                        </a>
                    @else <x-person-link :person="$child" /> @endif
                </li>
            @endforeach
        </ul>
    </section>

    @if (config('family.news'))
        @if ($coming->isNotEmpty())
            <section>
                <h2>{{ __('Coming up') }}</h2>
                <ul class="mt-4 grid gap-5 sm:grid-cols-2">@foreach ($coming as $post) <li wire:key="coming-{{ $post->id }}"><x-post-card :$post /></li> @endforeach</ul>
            </section>
        @endif
        <section>
            <h2>{{ __('News from this house') }}</h2>
            @if ($posts->isNotEmpty())
                <ul class="mt-4 grid gap-5 sm:grid-cols-2">@foreach ($posts as $post) <li wire:key="post-{{ $post->id }}"><x-post-card :$post /></li> @endforeach</ul>
            @else <p class="mt-3">{{ __('Nothing was shared here yet.') }}</p> @endif
            @unless ($belongs) <p class="mt-4 text-soft">{{ __('What a house shares only with its own people is not shown to others.') }}</p> @endunless
        </section>
    @endif
</div>
<div class="space-y-6">
    <dl class="panel facts">
        <dt class="text-soft">{{ __('Names') }}</dt><dd>{{ number_format($names) }}</dd>
        <dt class="text-soft">{{ __('Generations') }}</dt><dd>{{ $generations }}</dd>
        <dt class="text-soft">{{ __('With an account here') }}</dt><dd>{{ number_format($members) }}</dd>
    </dl>
    <x-book :$person :title="__('Family book')" :text="__('The history of the family and all names of this house on paper, for elders who do not use a phone and for gatherings. The last page has room for what is missing.')" />
    <section class="card">
        <h2>{{ __('Custodians of this house') }}</h2>
        @if ($custodians->isNotEmpty())
            <ul class="mt-4 space-y-3">
                @foreach ($custodians as $user)
                    <li>@if ($user->person && ! $user->person->concealed()) <x-person-link :person="$user->person" /> @else <span class="font-semibold"><bdi>{{ $user->shownName() }}</bdi></span> @endif</li>
                @endforeach
            </ul>
            <p class="mt-3 text-soft">{{ __('Ask them when something in the record of this house is missing or wrong.') }}</p>
        @else <p class="mt-3">{{ __('Nobody looks after this house yet. Elders and administrators do it until then.') }}</p> @endif
    </section>
    @if ($voices->isNotEmpty())
        <section class="card">
            <h2>{{ __('Voices of the elders') }}</h2>
            <ul class="mt-3 space-y-3">@foreach ($voices as $voice) <li><a class="link font-semibold wrap-anywhere" href="{{ route('voices.show', $voice) }}" dir="auto">{{ $voice->title }}</a> <span class="block text-soft">{{ $voice->person->displayName() }}</span></li> @endforeach</ul>
        </section>
    @endif
</div>
</div>
</div>
