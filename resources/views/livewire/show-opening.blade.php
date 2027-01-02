@php($writer = $opening->user)
<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <p class="app:hidden"><a class="inline-flex min-h-11 items-center underline underline-offset-4" href="{{ route('opportunities') }}">{{ __('Back to the opportunities') }}</a></p>
        <p class="mt-2">{{ $opening->kind->label() }}@if ($opening->field), {{ $opening->field->label() }}@endif</p>
        <h1 class="mt-1 wrap-anywhere"><bdi>{{ $opening->title }}</bdi></h1>
        @if ($opening->host || $opening->town) <p class="mt-2 text-lg"><bdi>{{ implode(', ', array_filter([$opening->host, $opening->town])) }}</bdi></p> @endif
        <div class="mt-6 flex flex-wrap gap-3">
            @if ($opening->link) <a class="button" href="{{ $opening->link }}" target="_blank" rel="noopener noreferrer nofollow">{{ __('Open the details') }}</a> @endif
            <a class="button-light" href="{{ $share }}" target="_blank" rel="noopener noreferrer">{{ __('Share on WhatsApp') }}</a>
            @if ($own) <a class="button-light" href="{{ route('opportunities.edit', $opening) }}">{{ __('Change') }}</a> @endif
        </div>
    </div>
</section>
<x-relief />
<div class="mx-auto grid max-w-page items-start gap-10 px-4 py-10 lg:grid-cols-[minmax(0,1fr)_23rem]">
<div class="min-w-0 space-y-6">
    @if ($opening->stopped_at)
        <div class="rounded-xl border-[1.5px] border-clay p-5">
            <p class="font-semibold">{{ __('This was taken down. Members do not see it.') }}</p>
            <p class="mt-1">{{ __('The reason:') }} <bdi>{{ $opening->stopped_because }}</bdi></p>
        </div>
    @elseif ($opening->isOver())
        <p class="note font-semibold">{{ $opening->closes_on ? __('It is too late for this one. The last day was :day.', ['day' => $opening->closes_on->format('d/m/Y')]) : __('This has been here for a long time. Check whether it is still open.') }}</p>
    @elseif ($opening->closes_on)
        <p class="text-lg font-semibold">{{ __('Last day: :day', ['day' => $opening->closes_on->format('d/m/Y')]) }}</p>
    @endif
    <p class="max-w-2xl text-lg whitespace-pre-line wrap-anywhere" dir="auto">{{ $opening->about }}</p>
    @if ($opening->link) <p class="max-w-2xl text-soft wrap-anywhere">{{ __('The details are on another website:') }} <bdi dir="ltr">{{ parse_url($opening->link, PHP_URL_HOST) }}</bdi></p> @endif
    @if ($own) <p><button type="button" class="link min-h-11 cursor-pointer" wire:click="delete" wire:confirm="{{ __('Delete this opportunity?') }}">{{ __('Delete') }}</button></p> @endif
</div>
<div class="space-y-6">
    <section class="panel">
        <h2>{{ __('Shared by') }}</h2>
        <div class="mt-4">
            @if ($writer->person && ! $writer->person->concealed()) <x-person-link :person="$writer->person" />
            @else <p class="flex items-center gap-3"><x-face :name="$writer->shownName()" /> <span class="font-semibold"><bdi>{{ $writer->shownName() }}</bdi></span></p> @endif
        </div>
        <p class="mt-4 text-soft">{{ __('The site does not check this. Be careful with anyone who asks for money before a job or a scholarship.') }}</p>
    </section>
    @if (config('family.directory'))
        <section class="card">
            <h2>{{ __('Help from a relative') }}</h2>
            <p class="mt-2">{{ __('Ask someone who knows the way to guide you with the application.') }}</p>
            <p class="mt-3"><a class="button-plain" href="{{ route('guides', array_filter(['field' => $opening->field?->value])) }}">{{ __('Find a guide') }}</a></p>
        </section>
    @endif
    @if ($cares)
        <section class="card">
            <h2>{{ __('For custodians') }}</h2>
            @if ($opening->stopped_at)
                <button class="button-plain mt-4" wire:click="putBack">{{ __('Put it back') }}</button>
            @else
                <form wire:submit="takeDown" class="mt-3 space-y-4">
                    <x-input name="reason" :label="__('Why should it go? The one who shared it reads this.')" wire:model="reason" dir="auto" maxlength="250" />
                    <button class="button-plain">{{ __('Take it down') }}</button>
                </form>
            @endif
        </section>
    @endif
</div>
</div>
</div>
