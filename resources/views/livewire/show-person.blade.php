@php($quotes = $person->citations->whereNotNull('quote'))
<div class="mx-auto max-w-4xl px-4 py-10">
    <p><a class="link" href="{{ route('people') }}">{{ __('Back to all names') }}</a></p>
    <h1 class="mt-4">{{ $person->displayName() }}</h1>
    @if (app()->getLocale() === 'ha-Arab') <span class="latin">{{ $person->name }}</span> @endif
    @if ($person->living_status === App\Enums\LivingStatus::Late)
        <p class="mt-1 text-soft">{{ __($person->sex === 'f' ? 'Late, female' : 'Late') }}</p>
    @endif

    @if ($twin = $person->possibleDuplicateOf)
        <p class="mt-4 rounded-lg bg-tint p-4"><a class="link" href="{{ route('people.show', $twin) }}">{{ __('May be the same person as :name', ['name' => $twin->displayName()]) }}</a></p>
    @endif

    <div class="mt-8 grid gap-8 sm:grid-cols-2">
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
        <section class="mt-8">
            <h2 class="mb-2">{{ __('Children') }} ({{ $person->children->count() }})</h2>
            <div class="grid gap-3 sm:grid-cols-2">@foreach ($person->children as $child) <x-person-link :person="$child" /> @endforeach</div>
        </section>
    @endif

    <dl class="mt-10 grid gap-x-6 gap-y-2 border-t border-line pt-6 sm:grid-cols-[14rem_1fr]">
        <dt class="text-soft">{{ __('Record number') }}</dt><dd>{{ $person->record_no }}</dd>
        @if ($person->unnamed_children_count)
            <dt class="text-soft">{{ __('Children counted, names not given') }}</dt><dd>{{ $person->unnamed_children_count }}</dd>
        @endif
        @if ($person->names->isNotEmpty())
            <dt class="text-soft">{{ __('Other names') }}</dt><dd><bdi>{{ $person->names->pluck('name')->implode(', ') }}</bdi></dd>
        @endif
        <dt class="text-soft">{{ __('Where this comes from') }}</dt>
        <dd>
            @foreach ($person->citations->pluck('source.title')->unique() as $title) <bdi class="block">{{ $title }}</bdi> @endforeach
            @foreach ($quotes as $citation) <bdi class="block text-soft">{{ $citation->quote }}</bdi> @endforeach
        </dd>
    </dl>
</div>
