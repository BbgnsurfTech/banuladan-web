<div>
<section class="hero">
    <div class="mx-auto flex max-w-page flex-col gap-6 px-4 py-8 md:flex-row md:items-end md:justify-between md:py-12">
        <div>
            <h1>{{ __('Opportunities') }}</h1>
            <p class="mt-3 max-w-2xl text-lg">{{ __('Jobs, scholarships and training that relatives heard of. Share what you find, so that nobody in the family misses it.') }}</p>
        </div>
        <a class="button flex-none self-start md:self-auto" href="{{ route('opportunities.new') }}">{{ __('Share an opportunity') }}</a>
    </div>
</section>
<div class="mx-auto max-w-page px-4 py-10">
    @if (config('family.directory'))
        <section class="mb-10 flex flex-wrap items-center gap-x-6 gap-y-3 rounded-2xl bg-tint p-5">
            <div class="min-w-60 flex-1"><h2>{{ __('Relatives who guide') }}</h2>
                <p class="mt-1">{{ $asked ? __('Relatives who wait for your answer: :count', ['count' => $asked]) : __('Someone in the family did it before you. Ask them to guide you with school, work or a business.') }}</p></div>
            <a class="button-plain" href="{{ route('guides') }}">{{ $asked ? __('Read and answer') : __('Find a guide') }}</a>
        </section>
    @endif

    @if ($mine->isNotEmpty())
        <section class="mb-10">
            <h2>{{ __('What I shared') }}</h2>
            <ul class="mt-3 divide-y divide-line border-y border-line">
                @foreach ($mine as $opening)
                    <li class="flex flex-wrap items-center gap-x-5 py-1" wire:key="mine-{{ $opening->id }}">
                        <a class="link flex min-h-11 items-center font-semibold" href="{{ route('opportunities.show', $opening) }}"><bdi>{{ $opening->title }}</bdi></a>
                        <span class="min-w-40 flex-1 text-soft">{{ $opening->stopped_at ? __('Taken down') : ($opening->isOver() ? __('Over, no longer in the list') : __('Members see it')) }}</span>
                        <a class="link flex min-h-11 items-center" href="{{ route('opportunities.edit', $opening) }}">{{ __('Change') }}<span class="sr-only"> {{ $opening->title }}</span></a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="grid gap-4 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)]">
        <div>
            <label for="search" class="mb-1 block font-semibold">{{ __('What are you looking for?') }}</label>
            <input id="search" type="search" wire:model.live.debounce.300ms="search" class="field" autocomplete="off" placeholder="{{ __('For example nursing, master or a town') }}">
        </div>
        <x-select name="kind" :label="__('Kind')" :options="['' => __('All')] + App\Enums\Chance::options()" wire:model.live="kind" />
        <x-select name="field" :label="__('Field')" :options="['' => __('All')] + App\Enums\Field::options()" wire:model.live="field" />
    </div>
    <p class="mt-5 text-soft" role="status">{{ __('Opportunities: :count', ['count' => number_format($openings->total())]) }}</p>
    @if ($openings->isEmpty())
        <x-empty icon="opportunities" class="mt-4">{{ $filtered ? __('Nothing like that yet. Try another word, or choose All.') : __('Nothing is here yet. Did you see a job, a scholarship or a course? Share it.') }}</x-empty>
    @endif
    <ul class="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($openings as $opening) <li wire:key="{{ $opening->id }}"><x-opening-card :$opening /></li> @endforeach
    </ul>
    @if ($openings->hasPages())
        <div class="mt-8 flex flex-wrap items-center gap-4">
            @if (! $openings->onFirstPage()) <button class="button-plain" wire:click="previousPage">{{ __('Previous') }}</button> @endif
            <span>{{ __('Page :page of :last', ['page' => $openings->currentPage(), 'last' => $openings->lastPage()]) }}</span>
            @if ($openings->hasMorePages()) <button class="button-plain" wire:click="nextPage">{{ __('Next') }}</button> @endif
        </div>
    @endif

    @if ($stopped->isNotEmpty())
        <section class="mt-12">
            <h2>{{ __('Taken down') }}</h2>
            <ul class="mt-3 divide-y divide-line border-y border-line">
                @foreach ($stopped as $opening)
                    <li class="py-2" wire:key="stopped-{{ $opening->id }}"><a class="link font-semibold" href="{{ route('opportunities.show', $opening) }}"><bdi>{{ $opening->title }}</bdi></a> <span class="block text-soft"><bdi>{{ $opening->stopped_because }}</bdi></span></li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
</div>
