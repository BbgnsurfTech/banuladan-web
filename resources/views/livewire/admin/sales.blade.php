@use('App\Models\BookOrder')
@use('App\Models\FundEntry')
<x-admin :title="__('Book sales')" :intro="__('How many family books were paid, and how much money came in.')" :$done :$problem>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="w-48"><x-select name="year" :label="__('Year')" :options="['' => __('All years')] + array_combine($years, $years)" wire:model.live="year" /></div>
        <button type="button" class="button-plain" wire:click="excel" wire:loading.attr="disabled">{{ __('Download all payments as Excel') }}</button>
    </div>
    <dl class="mt-6 grid gap-4 sm:grid-cols-3">
        @foreach ([[__('Money received'), FundEntry::money($total['amount']), null], [__('Books paid'), number_format($total['count']), null], [__('This month'), FundEntry::money($month['amount']), __('Books: :count', ['count' => number_format($month['count'])])]] as [$text, $sum, $more])
            <div class="card flex flex-col-reverse justify-end p-4!"><dt class="text-sm text-soft">{{ $text }}@if ($more) <span class="block">{{ $more }}</span> @endif</dt><dd class="display text-3xl wrap-anywhere"><bdi>{{ $sum }}</bdi></dd></div>
        @endforeach
    </dl>
    <p class="mt-3 text-sm text-soft">{{ __('This is what members paid, before the fee that Paystack keeps. Test payments and cancelled payments are not counted.') }}</p>

    @if ($total['count'])
        <div class="mt-10 grid gap-10 xl:grid-cols-2">
            <section>
                <h2>{{ __('By month') }}</h2>
                <ul class="mt-3 divide-y divide-line">
                    @foreach ($months as $name => $one)
                        <li class="py-3">
                            <span class="flex justify-between gap-4"><span><bdi>{{ $name }}</bdi> <span class="text-soft">({{ __('Books: :count', ['count' => number_format($one['count'])]) }})</span></span><bdi class="font-semibold">{{ FundEntry::money($one['amount']) }}</bdi></span>
                            <span class="mt-1 block h-2 rounded-full bg-teal" style="width: {{ max(1, round(100 * $one['amount'] / max(1, $months->max('amount')))) }}%" aria-hidden="true"></span>
                        </li>
                    @endforeach
                </ul>
            </section>
            <section>
                <h2>{{ __('By kind of book') }}</h2>
                <ul class="mt-3 divide-y divide-line">
                    @foreach ($labels as $level => $label)
                        <li class="flex justify-between gap-4 py-3"><span>{{ $label }} <span class="text-soft">({{ __('Books: :count', ['count' => number_format($levels[$level]['count'] ?? 0)]) }})</span></span><bdi class="font-semibold">{{ FundEntry::money($levels[$level]['amount'] ?? 0) }}</bdi></li>
                    @endforeach
                </ul>
                <h2 class="mt-8">{{ __('How it was paid') }}</h2>
                <ul class="mt-3 divide-y divide-line">
                    @foreach ([BookOrder::PAYSTACK => __('Through Paystack'), BookOrder::HAND => __('Written down by hand')] as $way => $label)
                        <li class="flex justify-between gap-4 py-3"><span>{{ $label }} <span class="text-soft">({{ __('Books: :count', ['count' => number_format($ways[$way]['count'] ?? 0)]) }})</span></span><bdi class="font-semibold">{{ FundEntry::money($ways[$way]['amount'] ?? 0) }}</bdi></li>
                    @endforeach
                </ul>
            </section>
        </div>
    @endif

    <h2 class="mt-12">{{ __('Payments') }}</h2>
    <details class="card mt-4 max-w-2xl" wire:ignore.self>
        <summary class="link min-h-11 cursor-pointer py-2 font-semibold">{{ __('Write down a payment by hand') }}</summary>
        <form wire:submit="give" class="mt-3 space-y-5">
            <p class="text-soft">{{ __('For someone who paid in cash or straight into the account. The book opens for them at once.') }}</p>
            <x-input name="email" type="email" :label="__('Email address of the member')" wire:model="email" required />
            <div><livewire:person-picker wire:model="person" :label="__('The head of the house in the book')" key="person" />
                @error('person') <p class="error" role="alert">{{ $message }}</p> @enderror</div>
            <x-input name="amount" :label="__('Amount in :currency', ['currency' => config('family.currency')])" wire:model="amount" inputmode="numeric" maxlength="10" required />
            <x-input name="note" :label="__('Note (optional)')" wire:model="note" dir="auto" maxlength="300" />
            <button class="button" wire:loading.attr="disabled">{{ __('Open the book for them') }}</button>
        </form>
    </details>
    @if ($orders->isEmpty()) <x-empty icon="records" class="mt-6">{{ __('Nobody has paid for a book yet.') }}</x-empty> @endif
    <ul class="mt-6 divide-y divide-line border-y border-line">
        @foreach ($orders as $order)
            <li class="py-4" wire:key="order-{{ $order->id }}">
                <div class="flex flex-wrap items-baseline gap-x-5 gap-y-1">
                    <bdi class="w-24">{{ $order->paid_at->timezone(config('family.timezone'))->format('d/m/Y') }}</bdi>
                    <span class="min-w-36 flex-1"><bdi class="font-semibold">{{ $order->user?->name ?? __('Someone who left') }}</bdi><span class="block text-soft"><bdi>{{ $order->title() }}</bdi></span></span>
                    <bdi @class(['font-semibold', 'line-through' => ! $order->counts()])>{{ FundEntry::money($order->amount) }}</bdi>
                </div>
                <p class="mt-1 text-sm wrap-anywhere text-soft">{{ $order->way() }}@if ($order->test) ({{ __('test, no money') }})@endif. <bdi>{{ $order->reference }}</bdi>@if ($order->note). <bdi>{{ $order->note }}</bdi>@endif</p>
                <p class="flex flex-wrap items-center gap-x-5 text-sm">
                    @if ($order->cancelled_at)
                        <span>{{ __('Cancelled by :name', ['name' => $order->cancelledBy?->name ?? __('Someone who left')]) }}</span>
                        <button type="button" class="link min-h-11 cursor-pointer" wire:click="restore({{ $order->id }})">{{ __('Count it again') }}</button>
                    @else
                        <span class="text-soft">{{ $order->isOpen() ? __('Open until :day', ['day' => $order->lastDay()]) : __('Closed') }}</span>
                        <button type="button" class="link min-h-11 cursor-pointer" wire:click="cancel({{ $order->id }})" wire:confirm="{{ __('Cancel this payment? Do this when the money was given back or it was written down by mistake. It no longer counts, and the book closes for them. To give money back, use Paystack.') }}">{{ __('Cancel this payment') }}</button>
                    @endif
                </p>
            </li>
        @endforeach
    </ul>
    @if ($orders->hasPages())
        <div class="mt-8 flex flex-wrap items-center gap-4">
            @if (! $orders->onFirstPage()) <button class="button-plain" wire:click="previousPage">{{ __('Previous') }}</button> @endif
            <span>{{ __('Page :page of :last', ['page' => $orders->currentPage(), 'last' => $orders->lastPage()]) }}</span>
            @if ($orders->hasMorePages()) <button class="button-plain" wire:click="nextPage">{{ __('Next') }}</button> @endif
        </div>
    @endif

    @if ($unfinished->isNotEmpty())
        <section class="mt-12">
            <h2>{{ __('Started and not paid') }}</h2>
            <p class="mt-1 max-w-2xl text-soft">{{ __('From the last 30 days. Most of them changed their mind. If someone says that they paid, ask Paystack.') }}</p>
            <ul class="mt-4 divide-y divide-line border-y border-line">
                @foreach ($unfinished as $order)
                    <li class="flex flex-wrap items-center gap-x-5 gap-y-1 py-3" wire:key="unfinished-{{ $order->id }}">
                        <bdi class="w-24">{{ $order->created_at->timezone(config('family.timezone'))->format('d/m/Y') }}</bdi>
                        <span class="min-w-36 flex-1"><bdi class="font-semibold">{{ $order->user?->name ?? __('Someone who left') }}</bdi><span class="block text-soft"><bdi>{{ $order->title() }}</bdi>, <bdi>{{ FundEntry::money($order->amount) }}</bdi></span></span>
                        <button type="button" class="link min-h-11 cursor-pointer" wire:click="ask({{ $order->id }})" wire:loading.attr="disabled">{{ __('Ask Paystack') }}</button>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-admin>
