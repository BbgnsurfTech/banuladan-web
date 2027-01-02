<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <h1>{{ __('Who has work') }}</h1>
        <p class="mt-3 max-w-2xl text-lg">{{ auth()->user()->overseesAll() ? __('What members answered when they were asked about work, so that the family can see where help is needed.') : __('What the members of the houses you look after answered when they were asked about work.') }}</p>
    </div>
</section>
<x-relief />
<div class="mx-auto max-w-page px-4 py-10">
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4" role="group" aria-label="{{ __('What to show') }}">
        @foreach ($tiles as $which => [$text, $many])
            <button type="button" wire:click="$set('show', '{{ $show === $which ? '' : $which }}')" aria-pressed="{{ $show === $which ? 'true' : 'false' }}"
                class="cursor-pointer rounded-xl border-[1.5px] border-line bg-page p-4 text-start hover:border-frame aria-pressed:border-teal aria-pressed:bg-teal aria-pressed:text-white">
                <span class="block font-display text-3xl font-bold">{{ number_format($many) }}</span><span class="block">{{ $text }}</span>
            </button>
        @endforeach
    </div>
    <p class="mt-3 text-soft">{{ __('Members with an account: :count. Relatives without an account are not counted here.', ['count' => number_format($total)]) }}</p>

    <div class="mt-8 grid max-w-3xl gap-4 sm:grid-cols-2">
        <div>
            <label for="search" class="mb-1 block font-semibold">{{ __('Search by name') }}</label>
            <input id="search" type="search" wire:model.live.debounce.300ms="search" class="field" autocomplete="off" placeholder="{{ __('Name, then a parent\'s name') }}">
        </div>
        <x-select name="show" :label="__('Show')" wire:model.live="show" :options="['' => __('Everyone'), 'working' => __('Have work'), 'not' => __('Have no work')] + collect(App\Enums\Employment::options())->map(fn ($text, $value) => $value === 'unsaid' ? __('Would rather not say') : $text)->all() + ['none' => __('No answer yet')]" />
    </div>
    <p class="mt-4 text-soft" role="status">{{ __('Names: :count', ['count' => number_format($members->total())]) }}</p>
    @if ($members->isEmpty()) <p class="note mt-4 max-w-xl">{{ __('Nobody fits this.') }}</p> @endif
    <ul class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($members as $member)
            @php($answer = $member->profile?->employment)
            @php($parent = $member->person->parents->first())
            <li wire:key="{{ $member->id }}">
                <x-person-link :person="$member->person" :note="implode('. ', array_filter([
                    $parent ? __(['m' => 'Son of :name', 'f' => 'Daughter of :name'][$member->person->sex] ?? 'Child of :name', ['name' => $parent->displayName()]) : null,
                    ($answer === App\Enums\Employment::Unsaid ? __('Would rather not say') : $answer?->label()) ?? __('No answer yet'),
                    $member->profile?->employment_at ? __('Answered on :date', ['date' => $member->profile->employment_at->format('d/m/Y')]) : null,
                ]))" />
            </li>
        @endforeach
    </ul>
    @if ($members->hasPages())
        <div class="mt-8 flex flex-wrap items-center gap-4">
            @if (! $members->onFirstPage()) <button class="button-plain" wire:click="previousPage">{{ __('Previous') }}</button> @endif
            <span>{{ __('Page :page of :last', ['page' => $members->currentPage(), 'last' => $members->lastPage()]) }}</span>
            @if ($members->hasMorePages()) <button class="button-plain" wire:click="nextPage">{{ __('Next') }}</button> @endif
        </div>
    @endif
    @if (config('family.opportunities')) <p class="note mt-10 max-w-2xl">{{ __('Do you know of a job or a course for someone here?') }} <a class="link" href="{{ route('opportunities.new') }}">{{ __('Share an opportunity') }}</a></p> @endif
</div>
</div>
