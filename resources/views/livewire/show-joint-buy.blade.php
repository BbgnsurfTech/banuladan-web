@php($money = App\Models\JointBuy::money(...))
<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <p class="app:hidden"><a class="back" href="{{ route('market.together') }}">{{ __('Buy together') }}</a></p>
        <p class="mt-2">{{ $buy->trade->label() }}@if ($buy->town), <bdi>{{ $buy->town }}</bdi>@endif</p>
        <h1 class="mt-1 wrap-anywhere"><bdi>{{ $buy->title }}</bdi></h1>
        <p class="mt-2 text-lg"><bdi class="font-semibold">{{ $money($buy->price) }}</bdi> / <bdi>{{ $buy->unit }}</bdi>@if ($buy->cheaper()), {{ __('you save :amount', ['amount' => $money($buy->cheaper())]) }}@endif</p>
        <div class="mt-6 flex flex-wrap gap-3">
            @if (! $mine && $buy->isShown()) <a class="button" href="#join">{{ __('Join') }}</a> @endif
            @if ($buy->isShown()) <a class="button-light" href="{{ $share }}" target="_blank" rel="noopener noreferrer">{{ __('Share on WhatsApp') }}</a> @endif
            @if ($own) <a class="button-light" href="{{ route('market.together.edit', $buy) }}">{{ __('Change') }}</a> @endif
        </div>
    </div>
</section>
<div class="mx-auto grid max-w-page items-start gap-10 px-4 py-10 lg:grid-cols-[minmax(0,1fr)_23rem]">
<div class="min-w-0 space-y-10">
    @if ($buy->stopped_at)
        <div class="card border-clay!">
            <p class="font-semibold">{{ __('This was taken down. Members do not see it.') }}</p>
            <p class="mt-1">{{ __('The reason:') }} <bdi>{{ $buy->stopped_because }}</bdi></p>
        </div>
    @elseif ($buy->closed_at) <p class="note font-semibold">{{ __('This is closed. Nobody can join any more.') }}</p>
    @elseif ($buy->isOver()) <p class="note font-semibold">{{ __('The time for this is over.') }}</p> @endif

    <section class="panel">
        <h2>{{ $buy->reached_at ? __('Enough relatives have joined') : __('Still missing: :count', ['count' => number_format($buy->missing())]) }}</h2>
        <x-slots :$buy class="mt-5" />
        <p class="mt-1">{{ __('Last day: :day', ['day' => $buy->ends_on->format('d/m/Y')]) }}</p>
        @if ($buy->isShown())
            <form id="join" wire:submit="join" class="mt-6 border-t border-line pt-5">
                <label for="amount" class="mb-1 block font-semibold">{{ __('How many do you take?') }} <bdi class="font-normal text-soft">({{ $buy->unit }})</bdi></label>
                <div class="flex flex-wrap items-center gap-3">
                    <div class="stepper" x-data><button type="button" aria-label="{{ __('One less') }}" x-on:click="$wire.amount = String(Math.max(1, (parseInt($wire.amount) || 1) - 1))">−</button>
                        <input id="amount" inputmode="numeric" maxlength="5" wire:model="amount" dir="ltr" @error('amount') aria-invalid="true" @enderror>
                        <button type="button" aria-label="{{ __('One more') }}" x-on:click="$wire.amount = String((parseInt($wire.amount) || 0) + 1)">+</button></div>
                    <button class="button">{{ $mine ? __('Save') : __('Join') }}</button>
                    @if ($mine) <button type="button" class="link min-h-11 cursor-pointer" wire:click="leave" wire:confirm="{{ __('Leave it? Your part is free for others then.') }}">{{ __('Leave') }}</button> @endif
                </div>
                @error('amount') <p class="error">{{ $message }}</p> @enderror
                @if ($mine) <p class="mt-4">{{ __('Your part:') }} <bdi class="font-semibold">{{ number_format($mine->amount) }} × {{ $money($buy->price) }} = {{ $money($mine->amount * $buy->price) }}</bdi></p> @endif
            </form>
        @endif
    </section>
    <p class="max-w-2xl text-lg whitespace-pre-line wrap-anywhere" dir="auto">{{ $buy->about }}</p>

    <section>
        <h2>{{ __('Who takes part') }}</h2>
        @if ($buy->shares->isEmpty()) <p class="mt-2">{{ __('Nobody yet. Be the first.') }}</p> @endif
        <ul class="mt-3 divide-y divide-line border-y border-line">
            @foreach ($buy->shares as $share)
                <li class="flex flex-wrap items-center gap-x-4 gap-y-1 py-2.5" wire:key="share-{{ $share->id }}">
                    <x-seller :user="$share->user" class="min-w-44 flex-1" /> <bdi class="font-semibold">{{ number_format($share->amount) }} × {{ $buy->unit }}</bdi>
                    @if ($own && $share->user_id !== auth()->id()) <button class="link min-h-11 cursor-pointer" wire:click="remove({{ $share->id }})" wire:confirm="{{ __('Take this person out of it?') }}">{{ __('Remove') }}</button> @endif
                </li>
            @endforeach
        </ul>
    </section>
    @if ($own)
        <p class="flex flex-wrap gap-x-6 gap-y-2">
            @if ($buy->closed_at) <button class="button-plain" wire:click="open">{{ __('Open it again') }}</button>
            @else <button class="button-plain" wire:click="close" wire:confirm="{{ __('Close it? Nobody can join after that.') }}">{{ __('We bought it, close it') }}</button> @endif
            <button type="button" class="link min-h-11 cursor-pointer" wire:click="delete" wire:confirm="{{ __('Delete this? Those who joined are told.') }}">{{ __('Delete') }}</button></p>
    @endif
</div>
<div class="space-y-6">
    <section class="panel">
        <h2>{{ __('Who buys it for all') }}</h2>
        <div class="mt-4">
            @if ($buy->user->person && ! $buy->user->person->concealed()) <x-person-link :person="$buy->user->person" :note="($relation = auth()->user()->kinTo($buy->user)) ? __('Your :relative', ['relative' => $relation]) : null" />
            @else <x-seller :user="$buy->user" /> @endif
        </div>
        @if (! $own) <p class="mt-4"><a class="button-plain w-full" href="{{ $buy->whatsappLink() }}" target="_blank" rel="noopener noreferrer">{{ __('Write on WhatsApp') }}</a></p> @endif
        <p class="mt-4 text-soft">{{ __('The site holds no money and does not check this. Pay only someone you know, and not before enough relatives have joined.') }}</p>
    </section>
    @if ($cares) <x-take-down :item="$buy" /> @endif
</div>
</div>
</div>
