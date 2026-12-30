@php($quotes = $person->citations->whereNotNull('quote'))
<div class="mx-auto max-w-6xl px-4 py-10 md:py-14">
    <p><a class="link" href="{{ route('people') }}">{{ __('Back to all names') }}</a></p>
    <h1 class="mt-4">{{ $person->displayName() }}</h1>
    @if ($latin = $person->latinName()) <span class="latin">{{ $latin }}</span> @endif
    @if ($relation) <p class="note mt-4 text-lg font-semibold">{{ __('Your :relative', ['relative' => $relation]) }}</p> @endif
    @if ($concealed) <p class="mt-3 text-soft">{{ __('This person asked for their name to be hidden.') }}</p> @endif
    @if ($person->living_status === App\Enums\LivingStatus::Late)
        <p class="mt-1 text-soft">{{ __($person->sex === 'f' ? 'Late, female' : 'Late') }}</p>
    @endif

    <p class="mt-4 flex flex-wrap gap-3">
        <a class="button-plain" href="{{ route('tree', ['show' => $person->record_no]) }}">{{ __('Show in the tree') }}</a>
        <a class="button-plain" href="{{ route('related', ['second' => $person->id]) }}">{{ __('How are we related?') }}</a>
        @unless ($concealed) <a class="button-plain" href="{{ route('people.suggest', $person) }}">{{ __('Suggest a correction') }}</a> @endunless
    </p>

    @if ($details)
        <dl class="card mt-6 grid gap-x-6 gap-y-2 sm:grid-cols-[14rem_1fr]">
            @foreach ($details as $part => $value)
                <dt class="text-soft">{{ ['phone' => __('Phone'), 'email' => __('Email'), 'town' => __('Town'), 'address' => __('Address'), 'birth_date' => __('Date of birth'), 'about' => __('About me')][$part] }}</dt>
                <dd class="whitespace-pre-line"><bdi>{{ $value }}</bdi></dd>
            @endforeach
        </dl>
    @endif

    @if ($twin = $person->possibleDuplicateOf)
        <p class="mt-4 rounded-lg bg-tint p-4"><a class="link" href="{{ route('people.show', $twin) }}">{{ __('May be the same person as :name', ['name' => $twin->displayName()]) }}</a></p>
    @endif

    <div class="mt-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($person->parents as $parent)
            <section>
                <h2 class="mb-2">{{ __(['father' => 'Father', 'mother' => 'Mother'][$parent->pivot->role] ?? 'Parent') }}</h2>
                <x-person-link :person="$parent" />
            </section>
        @endforeach
        @if ($spouses->isNotEmpty())
            <section>
                <h2 class="mb-2">{{ __('Married to') }}</h2>
                <div class="space-y-3">@foreach ($spouses as $spouse) <x-person-link :person="$spouse" /> @endforeach</div>
            </section>
        @endif
    </div>

    @if ($person->children->isNotEmpty())
        <section class="mt-10">
            <h2 class="mb-2">{{ __('Children') }} ({{ $person->children->count() }})</h2>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">@foreach ($person->children as $child) <x-person-link :person="$child" /> @endforeach</div>
        </section>
    @endif

    <dl class="mt-10 grid gap-x-6 gap-y-2 border-t border-line pt-6 sm:grid-cols-[14rem_1fr]">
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
        <section class="mt-10 border-t border-line pt-6">
            <h2>{{ __('For custodians') }}</h2>
            @if ($link)
                <div class="note mt-4 space-y-2" role="status">
                    <p>{{ $emailed ? __('The invitation was sent. You can also send this link yourself:') : __('Send this link to them yourself, for example on WhatsApp:') }}</p>
                    <p class="font-semibold break-all" dir="ltr">{{ $link }}</p>
                    <p>{{ __('It works once, for 14 days, and is not shown again.') }}</p>
                </div>
            @elseif ($canInvite)
                <form wire:submit="invite" class="mt-4 max-w-md space-y-4">
                    <x-input name="email" type="email" :label="__('Their email, if you have it')" wire:model="email" autocomplete="off" />
                    <button class="button">{{ __('Make an invitation') }}</button>
                </form>
            @elseif ($person->user)
                <p class="mt-2">{{ __('This person has an account.') }}</p>
            @endif
            <p class="mt-4"><button class="button-plain" wire:click="setHidden({{ $person->name_hidden ? 'false' : 'true' }})">{{ $person->name_hidden ? __('Show this name to members again') : __('Hide this name from members') }}</button></p>
        </section>
    @endif
</div>
