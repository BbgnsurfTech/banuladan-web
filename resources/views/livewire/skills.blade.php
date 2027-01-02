<div>
<section class="hero">
    <div class="mx-auto flex max-w-page flex-col gap-6 px-4 py-8 md:flex-row md:items-end md:justify-between md:py-12">
        <div>
            <h1>{{ __('Skills and workplaces') }}</h1>
            <p class="mt-3 max-w-2xl text-lg">{{ __('Find a relative who can help: by profession, skill, course, workplace or town. Everyone here chose to be listed.') }}</p>
        </div>
        <a class="button flex-none self-start md:self-auto" href="{{ route('me') }}#work">{{ $mine ? __('Change what I wrote') : __('Add what I do') }}</a>
    </div>
</section>
<x-relief />
<div class="mx-auto max-w-page px-4 py-10">
    @if ($ai)
        <form wire:submit="help" class="panel mb-8 max-w-3xl space-y-4">
            <h2>{{ __('Describe the help you need') }}</h2>
            <x-textarea name="need" :label="__('What do you need?')" rows="2" wire:model="need" maxlength="500" :placeholder="__('For example: my daughter wants to study medicine and needs someone to talk to')" />
            <button class="button">{{ __('Find who can help') }}</button>
            <p class="text-sm text-soft">{{ $service ? __('Only these words are sent to :service, an AI service outside this site. It says what to look for, and the site itself finds the relatives.', ['service' => $service]) : __('Only these words are sent to an AI service outside this site. It says what to look for, and the site itself finds the relatives.') }}</p>
        </form>
    @endif
    <div class="grid gap-4 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <div>
            <label for="search" class="mb-1 block font-semibold">{{ __('Who are you looking for?') }}</label>
            <input id="search" type="search" wire:model.live.debounce.300ms="search" class="field" autocomplete="off" placeholder="{{ __('For example nurse, Arabic or a workplace') }}">
        </div>
        <x-select name="field" :label="__('Field')" :options="['' => __('All')] + App\Enums\Field::options()" wire:model.live="field" />
    </div>
    <x-tick :label="__('Only people who are open to giving advice')" wire:model.live="advises" class="mt-1" />

    <div class="chips mt-4 flex flex-wrap gap-2" role="group" aria-label="{{ __('What to show') }}">
        @foreach (['people' => __('People'), 'places' => __('Workplaces'), 'skills' => __('Skills and professions')] as $which => $text)
            <button type="button" class="min-h-11 cursor-pointer rounded-lg border-[1.5px] border-line px-4 font-semibold hover:border-frame aria-pressed:border-teal aria-pressed:bg-teal aria-pressed:text-white" wire:click="show('{{ $which }}')" aria-pressed="{{ $shown === $which ? 'true' : 'false' }}">{{ $text }}</button>
        @endforeach
    </div>

    @if ($people)
        @if ($wanted)
            <div class="note mt-6 max-w-3xl">
                <p>{{ __(':helper looked for:', ['helper' => App\Support\Assistant::name()]) }} <bdi>{{ collect($wanted['fields'])->map(fn ($field) => App\Enums\Field::from($field)->label())->merge($wanted['words'])->implode(', ') }}</bdi></p>
                <button type="button" class="link min-h-11 cursor-pointer" wire:click="everything">{{ __('Show everyone') }}</button>
            </div>
        @endif
        @if ($chosen)
            <p class="mt-6 flex flex-wrap items-center gap-x-4"><span class="text-xl font-semibold"><bdi>{{ $chosen }}</bdi></span> <button type="button" class="link min-h-11 cursor-pointer" wire:click="everything">{{ __('Show everyone') }}</button></p>
        @endif
        <p class="mt-5 text-soft" role="status">{{ __('People: :count', ['count' => number_format($people->total())]) }}</p>
        @if ($people->isEmpty())
            <p class="note mt-4 max-w-xl">{{ $wanted ? __('Nobody who fits has written about it yet. Describe it in other words, or ask in Family life.') : ($filtered ? __('Nobody like that yet. Try another word, or choose All.') : __('Nobody has written anything yet. Be the first to add what you do.')) }}</p>
        @endif
        <ul class="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($people as $user)
                @php($all = $talents[$user->id] ?? collect())
                <li wire:key="{{ $user->id }}">
                    <a href="{{ route('people.show', $user->person) }}" class="flex h-full flex-col rounded-xl border-[1.5px] border-line bg-page p-4 hover:border-frame hover:bg-tint">
                        <span class="flex items-center gap-3">
                            <x-face :name="$user->person->displayName()" :picture="app(App\Support\Pictures::class)->of($user->person)" />
                            <span class="min-w-0 wrap-anywhere"><span class="block text-lg leading-snug font-semibold"><bdi>{{ $user->person->displayName() }}</bdi></span>
                                @if ($latin = $user->person->latinName()) <span class="latin">{{ $latin }}</span> @endif
                                <span class="block text-sm"><x-child-of :person="$user->person" :deep="true" /></span></span>
                        </span>
                        <span class="mt-3 block space-y-2">@foreach ($all->take($most) as $talent) <x-talent :$talent /> @endforeach</span>
                        @if ($all->count() > $most) <span class="mt-2 text-sm text-soft">{{ __('and :count more', ['count' => $all->count() - $most]) }}</span> @endif
                        @if ($user->profile?->advises) <span class="mt-auto block pt-4"><x-advises /> @if ($user->profile->advice)<span class="mt-1 block text-sm wrap-anywhere"><bdi>{{ $user->profile->advice }}</bdi></span>@endif</span> @endif
                    </a>
                </li>
            @endforeach
        </ul>
        @if ($people->hasPages())
            <div class="mt-8 flex flex-wrap items-center gap-4">
                @if (! $people->onFirstPage()) <button class="button-plain" wire:click="previousPage">{{ __('Previous') }}</button> @endif
                <span>{{ __('Page :page of :last', ['page' => $people->currentPage(), 'last' => $people->lastPage()]) }}</span>
                @if ($people->hasMorePages()) <button class="button-plain" wire:click="nextPage">{{ __('Next') }}</button> @endif
            </div>
        @endif
    @else
        <p class="mt-5 text-soft">{{ __('Choose one to see the people.') }}</p>
        @if ($groups->isEmpty()) <p class="note mt-4 max-w-xl">{{ $filtered ? __('Nothing like that yet. Try another word, or choose All.') : __('Nobody has written anything yet. Be the first to add what you do.') }}</p> @endif
        <ul class="mt-4 grid gap-x-8 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($groups as $group)
                <li class="border-b border-line" wire:key="{{ $shown }}-{{ $group['key'] }}">
                    <button type="button" class="flex min-h-12 w-full cursor-pointer items-center justify-between gap-4 px-2 py-2 text-start hover:bg-tint" wire:click="filter('{{ $shown === 'places' ? 'place' : 'skill' }}', @js($group['key']))">
                        <span class="link min-w-0 font-semibold wrap-anywhere"><bdi>{{ $group['name'] }}</bdi></span>
                        <span class="flex-none text-soft">{{ __('People: :count', ['count' => number_format($group['people'])]) }}</span>
                    </button>
                </li>
            @endforeach
        </ul>
    @endif
</div>
</div>
