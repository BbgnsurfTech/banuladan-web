<div>
<x-hero :title="$want ? __('Change what I am looking for') : __('Ask the family for something')" :back="$want ? [route('market.wanted.show', $want), __('Back')] : [route('market.wanted'), __('Back to what relatives look for')]"
    :intro="__('Something to buy, someone to do a job, or a thing to borrow. Every member can read it, with your name.')" />
<div class="mx-auto grid max-w-page items-start gap-10 px-4 py-10 lg:grid-cols-[minmax(0,1fr)_23rem]">
    <form wire:submit="save" class="panel min-w-0 space-y-5">
        <x-draft-note :from="$draftFrom" />
        <x-input name="about.title" :label="__('What do you need?')" wire:model.live.debounce.500ms="about.title" dir="auto" maxlength="120" :placeholder="__('For example a tailor for a wedding')" required />
        <x-select name="about.trade" :label="__('What kind is it?')" :options="['' => __('Choose')] + App\Enums\Trade::options()" wire:model="about.trade" required />
        <x-textarea name="about.about" :label="__('More about it: how many, which size, what you can pay (optional)')" rows="4" wire:model="about.about" />
        <div class="grid gap-5 sm:grid-cols-2">
            <x-input name="about.town" :label="__('Where? (optional)')" wire:model="about.town" dir="auto" maxlength="80" />
            <x-input name="about.ends_on" type="date" :label="__('When do you need it? (optional)')" wire:model="about.ends_on" />
        </div>
        <p class="text-soft">{{ __('It leaves the list by itself after that day. Without a day it stays for :days days.', ['days' => App\Models\Want::DAYS]) }}</p>
        <div class="flex flex-wrap items-center gap-4">
            <button class="button">{{ $want ? __('Save') : __('Ask the family') }}</button>
            @if (! $want) <x-draft :parts="['about']" :kept="$draftFrom" /> @endif
        </div>
    </form>
    <section class="note" aria-live="polite">
        <h2>{{ __('Perhaps they have it already') }}</h2>
        @if ($shops->isEmpty() && $talents->isEmpty())
            <p class="mt-2 text-soft">{{ __('While you write, relatives who sell it or can do it appear here.') }}</p>
        @endif
        <ul class="mt-4 space-y-3">
            @foreach ($shops as $shop)
                <li wire:key="shop-{{ $shop->id }}"><a href="{{ route('market.show', $shop) }}" target="_blank" class="flex items-center gap-3 surface p-3 wrap-anywhere">
                    <span class="w-14 flex-none"><x-shop-picture :name="$shop->name" :trade="$shop->trade" :picture="$shop->picture ?? $shop->wares->firstWhere('picture')?->picture" :size="App\Support\Pictures::LARGE" class="aspect-square rounded-lg [&_svg]:size-8!" /></span>
                    <span class="min-w-0"><bdi class="block font-semibold">{{ $shop->name }}</bdi><bdi class="block text-sm text-soft">{{ $shop->user->shownName() }}</bdi></span></a></li>
            @endforeach
            @foreach ($talents as $talent) <li wire:key="talent-{{ $talent->id }}"><x-person-link :person="$talent->user->person" :note="$talent->name" /></li> @endforeach
        </ul>
    </section>
</div>
</div>
