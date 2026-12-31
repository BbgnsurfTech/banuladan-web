@use('App\Models\FundEntry')
<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <h1>{{ __('Support fund') }}</h1>
        <p class="mt-3 max-w-2xl text-lg">{{ __('What relatives gave, and what it was used for. The site only keeps the book. No money goes through it.') }}</p>
    </div>
</section>
<x-relief />
<div class="mx-auto max-w-page px-4 py-10">
    <div class="max-w-48"><x-select name="year" :label="__('Year')" :options="['' => __('All years')] + array_combine($years, $years)" wire:model.live="year" /></div>
    <dl class="mt-6 grid gap-4 sm:grid-cols-3">
        @foreach ([[__('Given'), $given], [__('Used to help'), $helped], [__('Left in the fund today'), $left]] as [$text, $sum])
            <div class="flex flex-col-reverse justify-end rounded-xl bg-tint p-5"><dt class="text-soft">{{ $text }}</dt><dd class="font-display text-3xl font-bold wrap-anywhere"><bdi>{{ FundEntry::money($sum) }}</bdi></dd></div>
        @endforeach
    </dl>

    <div class="mt-10 grid gap-10 md:grid-cols-2">
        <section>
            <h2>{{ __('What it helped with') }}</h2>
            @if ($purposes->isEmpty()) <p class="mt-3 text-soft">{{ __('Nothing yet.') }}</p> @endif
            <ul class="mt-3 divide-y divide-line">
                @foreach ($purposes as $one)
                    <li class="py-3">
                        <span class="flex justify-between gap-4"><span>{{ $one->label }}</span><bdi class="font-semibold">{{ FundEntry::money($one->total) }}</bdi></span>
                        <span class="mt-1 block h-2 rounded-full bg-teal" style="width: {{ max(1, round(100 * $one->total / $purposes->max('total'))) }}%" aria-hidden="true"></span>
                    </li>
                @endforeach
            </ul>
            <p class="mt-3 text-soft">{{ __('Who was helped is known only to the elders and administrators who keep the fund.') }}</p>
        </section>
        <section>
            <h2>{{ __('Relatives who gave') }}</h2>
            <p class="mt-3 text-soft">{{ __('Only those who agreed that their name stands here.') }}</p>
            <ul class="mt-3 flex flex-wrap gap-x-6 gap-y-1">
                @foreach ($givers as $one)
                    <li>@if ($one->person) <a class="link inline-flex min-h-11 items-center" href="{{ route('people.show', $one->person) }}"><bdi>{{ $one->who() }}</bdi></a> @else <span class="inline-flex min-h-11 items-center"><bdi>{{ $one->who() }}</bdi></span> @endif</li>
                @endforeach
            </ul>
        </section>
    </div>

    @if ($mine->isNotEmpty())
        <section class="mt-10 max-w-2xl">
            <h2>{{ __('Written down about you') }}</h2>
            <p class="mt-1 text-soft">{{ __('You and those who keep the fund see this. If something is wrong, tell an elder.') }}</p>
            <ul class="mt-3 divide-y divide-line border-y border-line">
                @foreach ($mine as $one)
                    <li class="flex flex-wrap gap-x-5 py-3" wire:key="mine-{{ $one->id }}"><bdi class="w-28">{{ $one->day->format('d/m/Y') }}</bdi><span class="flex-1">{{ $one->isHelp() ? __('Help').': '.$one->purpose->label() : __('You gave') }}</span><bdi class="font-semibold">{{ FundEntry::money($one->amount) }}</bdi></li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($keeps)
        <section class="mt-12 border-t border-line pt-10" id="book">
            <h2>{{ __('For those who keep the fund') }}</h2>
            <p class="mt-1 max-w-2xl text-soft">{{ __('Elders and administrators read and write this part. A line cannot be changed afterwards. Cancel a wrong one and write it again.') }}</p>
            <form wire:submit="record" class="panel mt-5 max-w-2xl space-y-5">
                <x-select name="kind" :label="__('What happened?')" :options="[FundEntry::GIVEN => __('Someone gave to the fund'), FundEntry::HELP => __('The fund helped someone')]" wire:model="kind" />
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-input name="amount" :label="__('Amount in :currency', ['currency' => config('family.currency')])" wire:model="amount" inputmode="numeric" maxlength="20" dir="ltr" required />
                    <x-input name="day" type="date" :label="__('Day')" wire:model="day" required />
                </div>
                <div wire:show="kind === 'help'"><x-select name="purpose" :label="__('What for')" :options="['' => __('Choose')] + App\Enums\Aid::options()" wire:model="purpose" /></div>
                <div><livewire:person-picker wire:model="person" :label="__('Who? Look for the name')" key="who" />
                    @error('person') <p class="error" role="alert">{{ $message }}</p> @enderror</div>
                <x-input name="name" :label="__('Or write the name of someone who is not in the record')" wire:model="name" dir="auto" maxlength="120" />
                <div wire:show="kind === 'given'"><x-tick name="named" :label="__('Members may read that this person gave')" :help="__('Tick this only when they agreed. The amount is not shown. Leave both names empty for a gift without a name.')" wire:model="named" /></div>
                <x-textarea name="note" :label="__('Note for those who keep the fund (optional)')" rows="2" wire:model="note" />
                <button class="button" wire:loading.attr="disabled">{{ __('Write it in the book') }}</button>
            </form>

            <div class="mt-10 flex flex-wrap items-center justify-between gap-4"><h3>{{ __('The book') }}</h3>
                <button class="button-plain" wire:click="excel" wire:loading.attr="disabled">{{ __('Download the book as Excel') }}</button></div>
            @if ($book->isEmpty()) <p class="note mt-4 max-w-xl">{{ __('Nothing is written yet. Start with what the fund holds today, as a gift without a name.') }}</p> @endif
            <ul class="mt-4 divide-y divide-line border-y border-line">
                @foreach ($book as $one)
                    <li class="py-4" wire:key="line-{{ $one->id }}">
                        <div class="flex flex-wrap items-baseline gap-x-5 gap-y-1">
                            <bdi class="w-28">{{ $one->day->format('d/m/Y') }}</bdi>
                            <span class="min-w-48 flex-1"><bdi class="font-semibold">{{ $one->who() }}</bdi> <span class="block text-soft">{{ $one->isHelp() ? __('Help').': '.$one->purpose->label() : __('Given').($one->named ? '. '.__('Members may read the name') : '') }}</span></span>
                            <bdi @class(['font-semibold', 'line-through' => $one->cancelled_at])>{{ FundEntry::money($one->isHelp() ? -$one->amount : $one->amount) }}</bdi>
                        </div>
                        @if ($one->note) <p class="mt-1 wrap-anywhere"><bdi>{{ $one->note }}</bdi></p> @endif
                        <p class="mt-1 text-sm text-soft">{{ __('Written by :name', ['name' => $one->user?->name ?? __('Someone who left')]) }}</p>
                        @if ($one->cancelled_at)
                            <p class="mt-1 text-sm">{{ __('Cancelled by :name', ['name' => $one->cancelledBy?->name ?? __('Someone who left')]) }}: <bdi>{{ $one->cancelled_because }}</bdi></p>
                        @else
                            <details wire:ignore.self>
                                <summary class="link inline-flex min-h-11 cursor-pointer items-center">{{ __('Cancel this line') }}</summary>
                                <form wire:submit="cancel({{ $one->id }})" class="flex max-w-xl flex-wrap items-end gap-3 pb-2">
                                    <div class="min-w-56 flex-1"><x-input name="because.{{ $one->id }}" :label="__('Why?')" wire:model="because.{{ $one->id }}" maxlength="300" dir="auto" required /></div>
                                    <button class="button-plain">{{ __('Cancel it') }}</button>
                                </form>
                            </details>
                        @endif
                    </li>
                @endforeach
            </ul>
            @if ($book->hasPages())
                <div class="mt-8 flex flex-wrap items-center gap-4">
                    @if (! $book->onFirstPage()) <button class="button-plain" wire:click="previousPage">{{ __('Previous') }}</button> @endif
                    <span>{{ __('Page :page of :last', ['page' => $book->currentPage(), 'last' => $book->lastPage()]) }}</span>
                    @if ($book->hasMorePages()) <button class="button-plain" wire:click="nextPage">{{ __('Next') }}</button> @endif
                </div>
            @endif
        </section>
    @endif
</div>
</div>
