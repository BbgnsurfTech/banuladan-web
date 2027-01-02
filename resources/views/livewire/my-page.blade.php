<div>
@if ($part)
    <x-hero :title="$title" :back="[route('me'), __('My page')]" />
    <div class="mx-auto max-w-page px-4 py-10">
        <div class="max-w-3xl">
            @if ($part === 'work') <livewire:my-work />
            @elseif ($part === 'notifications') <livewire:phone-notes />
            @else @include('livewire.my-page.'.$part) @endif
        </div>
    </div>
@else
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center app:mt-0! app:flex-col app:items-center! app:gap-3 app:text-center">
            <x-face :name="$person?->displayName() ?? auth()->user()->name" :picture="$face" big />
            <div>
                <p>{{ __('My page') }}</p>
                <h1>{{ $person?->displayName() ?? auth()->user()->name }}</h1>
                @if ($latin = $person?->latinName()) <span class="latin text-white! app:text-center!">{{ $latin }}</span> @endif
                @if ($person) <div class="mt-1 text-lg [&_span]:text-white!"><x-child-of :$person :deep="true" /></div>
                @else <p class="mt-1 text-lg">{{ __('Your account is not joined to a name in the record.') }}
                    @if (auth()->user()->isAdmin()) <a class="inline-flex min-h-11 items-center underline underline-offset-4" href="{{ route('admin.access', ['join' => auth()->id()]) }}">{{ __('Join it to my name') }}</a> @else {{ __('An administrator can do that for you.') }} @endif</p> @endif
            </div>
        </div>
        @if ($person)
            <div class="mt-6 flex flex-wrap gap-3 app:mt-4 app:justify-center app:gap-2">
                <a class="button" href="{{ route('tree', ['show' => $person->record_no]) }}">{{ __('Show where I am') }}</a>
                <a class="button-light" href="{{ route('people.show', $person) }}">{{ __('See my page as others do') }}</a>
                <a class="button-light" href="{{ route('people.suggest', $person) }}">{{ __('Correct my record') }}</a>
            </div>
        @endif
    </div>
</section>
<div class="mx-auto max-w-page space-y-8 px-4 py-8 app:space-y-6 app:py-6">
    <x-my-book ended />
    @if ($drafts->isNotEmpty())
        <section class="panel" id="drafts">
            <h2>{{ __('My drafts') }}</h2>
            <p class="mt-1 text-soft">{{ __('You have not sent these yet. Only you see them. A draft that is not touched for :days days is deleted.', ['days' => App\Models\Draft::DAYS]) }}</p>
            <ul class="mt-3 divide-y divide-line">
                @foreach ($drafts as $draft)
                    <li class="flex flex-wrap items-center gap-x-5 gap-y-1 py-3" wire:key="draft-{{ $draft['id'] }}">
                        <div class="min-w-52 flex-1 wrap-anywhere"><span class="font-semibold"><bdi>{{ $draft['title'] }}</bdi></span>
                            @if ($draft['words'] !== '') <span class="block"><bdi>{{ $draft['words'] }}</bdi></span> @endif
                            <span class="block text-sm text-soft"><bdi>{{ $draft['at']->timezone(config('family.timezone'))->format('d/m/Y H:i') }}</bdi></span></div>
                        <a class="button-plain" href="{{ $draft['url'] }}">{{ __('Go on') }}<span class="sr-only"> {{ $draft['title'] }}</span></a>
                        <button type="button" class="link min-h-11 cursor-pointer" wire:click="removeDraft({{ $draft['id'] }})" wire:confirm="{{ __('Discard this draft? What you wrote here is lost.') }}">{{ __('Discard') }}<span class="sr-only"> {{ $draft['title'] }}</span></button>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Each row opens a page of its own. The ids are for links from before, when all of it stood on this page. --}}
    <div class="grid items-start gap-x-8 gap-y-6 md:grid-cols-2 lg:grid-cols-3">
        @foreach ($groups as $group => $rows)
            <section>
                <h2 class="px-1 text-base! text-soft">{{ $group }}</h2>
                <ul class="rows mt-2">
                    @foreach ($rows as $name => $row) <x-app-row :id="['notifications' => 'phone-notes', 'book' => 'in-book'][$name] ?? $name" :href="$row['url'] ?? route('me', $name)" :icon="$row['icon']" :note="$row['note'] ?? null" class="scroll-mt-24">{{ $row['title'] }}</x-app-row> @endforeach
                </ul>
            </section>
        @endforeach
    </div>
</div>
@endif
</div>
