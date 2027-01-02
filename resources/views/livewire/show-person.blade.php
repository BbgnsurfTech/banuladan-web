@php($quotes = $person->citations->whereNotNull('quote'))
<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <p class="app:hidden"><a class="inline-flex min-h-11 items-center underline underline-offset-4" href="{{ route('people') }}">{{ __('Back to all names') }}</a></p>
        <div class="mt-3 flex flex-col gap-5 sm:flex-row sm:items-center app:mt-0! app:flex-col app:items-center! app:gap-3 app:text-center">
            <x-face :name="$person->displayName()" :$picture big />
            <div>
                <h1>{{ $person->displayName() }}</h1>
                @if ($latin = $person->latinName()) <span class="latin text-white! app:text-center!">{{ $latin }}</span> @endif
                @unless ($concealed) <div class="mt-1 text-lg [&_span]:text-white!"><x-child-of :$person :deep="true" /></div> @endunless
                @if ($who && $through['by'] === 'mother')
                    <p class="mt-1 text-lg">
                        {{ $person->parents->contains($who)
                            ? __(['m' => ':family through his mother, :name.', 'f' => ':family through her mother, :name.'][$person->sex] ?? ':family through their mother, :name.', ['family' => config('family.name'), 'name' => $who->displayName()])
                            : __(':family through :name.', ['family' => config('family.name'), 'name' => $who->displayName()]) }}
                        @if ($outside) {{ __('Father: :name, from another family.', ['name' => $outside->displayName()]) }} @endif
                    </p>
                @endif
                @if ($concealed) <p class="mt-1 text-lg">{{ __('This person asked for their name to be hidden.') }}</p> @endif
                <p class="mt-3 flex flex-wrap gap-2 empty:hidden app:justify-center">
                    @if ($relation) <span class="rounded-full bg-brick px-4 py-1 font-semibold text-[#2a1207]">{{ __('Your :relative', ['relative' => $relation]) }}</span> @endif
                    @if (auth()->user()->person_id === $person->id) <span class="rounded-full bg-brick px-4 py-1 font-semibold text-[#2a1207]">{{ __('You') }}</span> @endif
                    @if ($late = App\Livewire\FamilyTree::late($person)) <span class="rounded-full border border-white px-4 py-1">{{ $late }}</span> @endif
                </p>
            </div>
        </div>
        <div class="mt-6 flex flex-wrap gap-3 app:mt-4 app:justify-center app:gap-2">
            <a class="button" href="{{ route('tree', ['show' => $person->record_no]) }}">{{ __('Show in the tree') }}</a>
            <a class="button-light" href="{{ route('related', ['second' => $person->id]) }}">{{ __('How are we related?') }}</a>
            @if (! $concealed && $person->children->isNotEmpty()) <a class="button-light" href="{{ route('branches.show', $person) }}">{{ __('The page of this house') }}</a> @endif
            @unless ($concealed) <a class="button-light" href="{{ route('people.suggest', $person) }}">{{ $draft ? __('Go on with my draft') : __('Suggest a correction') }}</a> @endunless
        </div>
        @unless ($concealed) <p class="mt-3 app:mt-1 app:text-center"><a class="inline-flex min-h-11 items-center underline underline-offset-4" href="{{ route('privacy', ['record' => $person->record_no]) }}#ask">{{ __('Ask to hide this name or take it out') }}</a></p> @endunless
    </div>
</section>
<x-relief />
<div class="mx-auto grid max-w-page items-start gap-10 px-4 py-10 lg:grid-cols-[minmax(0,1fr)_23rem]">
<div>
    @if ($twin = $person->possibleDuplicateOf)
        <p class="note mb-8"><a class="link" href="{{ route('people.show', $twin) }}">{{ __('May be the same person as :name', ['name' => $twin->displayName()]) }}</a></p>
    @endif

    <div class="grid gap-8 sm:grid-cols-2">
        @foreach ($person->parents as $parent)
            <section>
                <h2 class="mb-3">{{ __(['father' => 'Father', 'mother' => 'Mother'][$parent->pivot->role] ?? 'Parent') }}</h2>
                <x-person-link :person="$parent" />
            </section>
        @endforeach
        @if ($who?->is($person) && $through['by'] === 'no-father')
            <section>
                <h2 class="mb-3">{{ __('Father') }}</h2>
                <p class="text-soft">{{ __('Father not recorded.') }} <a class="link" href="{{ route('people.suggest', ['person' => $person, 'add' => 'father']) }}">{{ __('Tell us who he is') }}</a></p>
            </section>
        @endif
        @if ($spouses->isNotEmpty())
            <section>
                <h2 class="mb-3">{{ __('Married to') }}</h2>
                <div class="space-y-3">@foreach ($spouses as $spouse) <x-person-link :person="$spouse" /> @endforeach</div>
            </section>
        @endif
    </div>

    @if ($who && ! $who->is($person) && $through['by'] !== 'mother')
        <p class="mt-6 text-sm text-soft">{{ __('Not known yet whether through the father or the mother.') }}
            {{ $through['by'] === 'no-sex' ? __('The record does not say whether :name is a man or a woman.', ['name' => $who->displayName()]) : __('The father of :name is not recorded.', ['name' => $who->displayName()]) }}
            <a class="link" href="{{ route('people.show', $who) }}">{{ __('Open the page of :name', ['name' => $who->displayName()]) }}</a></p>
    @endif

    @if ($person->children->isNotEmpty())
        <section class="mt-10">
            <h2 class="mb-3">{{ __('Children') }} ({{ $person->children->count() }})</h2>
            <div class="grid gap-3 sm:grid-cols-2">@foreach ($person->children as $child) <x-person-link :person="$child" /> @endforeach</div>
        </section>
    @endif

    @if ($person->parents->isEmpty() && $person->children->isEmpty() && $spouses->isEmpty())
        <p class="note">{{ __('No parents, children or marriage are recorded yet.') }}</p>
    @endif
</div>
<div class="space-y-6">
    @if ($details)
        <dl class="panel facts">
            @foreach ($details as $part => $value)
                <dt class="text-soft">{{ ['phone' => __('Phone'), 'email' => __('Email'), 'town' => __('Town'), 'address' => __('Address'), 'birth_date' => __('Date of birth'), 'about' => __('About me')][$part] }}</dt>
                <dd class="whitespace-pre-line">@if ($part === 'phone')<x-phone-link :number="$value" />@else<bdi>{{ $value }}</bdi>@endif</dd>
            @endforeach
        </dl>
    @endif

    @if ($employment) <dl class="card facts"><dt class="text-soft">{{ __('Work at the moment') }}</dt><dd>{{ $employment->label() }}</dd></dl> @endif

    @if ($talents->isNotEmpty())
        <section class="panel">
            <h2>{{ __('Work, education and skills') }}</h2>
            @if ($person->user->profile?->advises) <p class="mt-3"><x-advises /> @if ($person->user->profile->advice)<span class="mt-2 block"><bdi>{{ $person->user->profile->advice }}</bdi></span>@endif
                @if (config('family.opportunities') && $person->user->isNot(auth()->user()) && ! $person->name_hidden) <a class="button-plain mt-3" href="{{ route('guides', ['with' => $person->record_no]) }}">{{ __('Ask for guidance') }}</a> @endif</p> @endif
            @foreach ($talents as $kind => $all)
                <h3 class="mt-5 font-semibold">{{ ['work' => __('Work'), 'education' => __('Education'), 'skill' => __('Skills')][$kind] }}</h3>
                <ul class="mt-2 space-y-3">
                    @foreach ($all as $talent)
                        <li class="flex items-start gap-4" wire:key="talent-{{ $talent->id }}"><x-talent class="flex-1" :$talent :link="true" />
                            @if ($cares && $person->user->id !== auth()->id()) <button class="link -my-2 min-h-11 cursor-pointer text-sm" wire:click="removeTalent({{ $talent->id }})" wire:confirm="{{ __('Remove “:name” from this page?', ['name' => $talent->name]) }}">{{ __('Remove') }}<span class="sr-only"> {{ $talent->name }}</span></button> @endif
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </section>
    @endif

    @if ($voices->isNotEmpty())
        <section class="panel">
            <h2>{{ __('In their own voice') }}</h2>
            <ul class="mt-3 space-y-3">@foreach ($voices as $voice) <li><a class="link font-semibold wrap-anywhere" href="{{ route('voices.show', $voice) }}" dir="auto">{{ $voice->title }}</a> @if ($voice->length()) <span class="block text-soft">{{ __('Length: :time', ['time' => $voice->length()]) }}</span> @endif</li> @endforeach</ul>
        </section>
    @endif

    @if ($shops->isNotEmpty())
        <section class="panel">
            <h2>{{ __('In the family market') }}</h2>
            <ul class="mt-3 space-y-3">
                @foreach ($shops as $shop) <li><a class="link font-semibold" href="{{ route('market.show', $shop) }}"><bdi>{{ $shop->name }}</bdi></a> <span class="block text-soft">{{ $shop->trade->label() }}</span></li> @endforeach
            </ul>
        </section>
    @endif

    <dl class="card facts">
        <dt class="text-soft">{{ __('Record number') }}</dt><dd>{{ $person->record_no }}</dd>
        @if ($person->unnamed_children_count)
            <dt class="text-soft">{{ __('Children counted, names not given') }}</dt><dd>{{ $person->unnamed_children_count }}</dd>
        @endif
        @if (! $concealed && $person->names->isNotEmpty())
            <dt class="text-soft">{{ __('Other names') }}</dt><dd><bdi>{{ $person->names->pluck('name')->implode(', ') }}</bdi></dd>
        @endif
        <dt class="text-soft">{{ __('Where this comes from') }}</dt>
        <dd>
            @foreach ($person->citations->pluck('source.title')->unique() as $title) <bdi class="block">{{ $title }}</bdi> @endforeach
            {{-- The old notes can name people who asked to be hidden, so only custodians read them. --}}
            @if ($cares) @foreach ($quotes as $citation) <bdi class="block text-soft">{{ $citation->quote }}</bdi> @endforeach @endif
        </dd>
    </dl>

    @if ($cares)
        <section class="card">
            <h2>{{ __('For custodians') }}</h2>
            @if ($link)
                <x-invitation class="mt-4" :$messages :$emailed />
            @elseif ($canInvite)
                <form wire:submit="invite" class="mt-4 space-y-4">
                    <x-input name="email" type="email" :label="__('Their email, if you have it')" wire:model="email" autocomplete="off" />
                    <button class="button">{{ __('Make an invitation') }}</button>
                </form>
            @elseif ($person->user)
                <p class="mt-2">{{ __('This person has an account.') }}</p>
            @endif
            @if ($picture && auth()->user()->person_id !== $person->id) <p class="mt-4"><button class="button-plain" wire:click="removePicture" wire:confirm="{{ __('Remove the picture of this person?') }}">{{ __('Remove their picture') }}</button></p> @endif
            <p class="mt-4"><button class="button-plain" wire:click="setHidden({{ $person->name_hidden ? 'false' : 'true' }})">{{ $person->name_hidden ? __('Show this name to members again') : __('Hide this name from members') }}</button></p>
        </section>
    @endif

    @if ($hindrances !== null)
        <section class="card">
            <h2>{{ __('For administrators') }}</h2>
            @error('removal') <p class="error mt-2" role="alert">{{ $message }}</p> @enderror
            @if ($hindrances)
                <details class="mt-2"><summary class="link min-h-11 cursor-pointer py-2">{{ __('Why can this person not be removed?') }}</summary>
                    <ul class="list-disc space-y-1 ps-5">@foreach ($hindrances as $line) <li>{{ $line }}</li> @endforeach</ul>
                </details>
            @else
                <p class="mt-2 text-soft">{{ __('Only for someone who was added by mistake. You can put them back later.') }}</p>
                <p class="mt-4"><button class="button-plain text-hot!" wire:click="remove" wire:loading.attr="disabled" wire:confirm="{{ __('Remove :name, record number :number, from the family record? They disappear for everyone. You can put them back under Administration, Removed people.', ['name' => $person->displayName(), 'number' => $person->record_no]) }}">{{ __('Remove this person') }}</button></p>
            @endif
        </section>
    @endif
</div>
</div>
</div>
