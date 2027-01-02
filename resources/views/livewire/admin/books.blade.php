@use('App\Models\BookOrder')
@use('App\Models\FundEntry')
<x-admin :title="__('Paid family books')" :intro="__('A family book opens for a member once it is paid. Here you choose what it costs and where the money goes.')" :$done :$problem>
    <div class="grid items-start gap-8 xl:grid-cols-2">
        <form wire:submit="savePrices" class="panel space-y-5">
            <h2>{{ __('What a book costs') }}</h2>
            @foreach ($labels as $level => $label)
                <x-input name="prices.{{ $level }}" :label="$label.' ('.config('family.currency').')'" wire:model="prices.{{ $level }}" inputmode="numeric" maxlength="10" required />
            @endforeach
            <x-input name="days" type="number" min="1" max="3650" :label="__('Days to download it after paying')" wire:model="days" required />
            <p class="text-soft">{{ __('With 0 the book is free for every member.') }}</p>
            <button class="button">{{ __('Save') }}</button>
        </form>
        <div class="space-y-8">
            <form wire:submit="saveKey" class="panel space-y-5">
                <h2>{{ __('The Paystack account') }}</h2>
                <p>@if ($end) <strong>{{ $testing ? __('Test key') : __('Connected') }}.</strong> {{ __('The key ends in :end.', ['end' => $end]) }} @else <strong>{{ __('Not connected') }}.</strong> {{ __('Until then nobody can pay on the site.') }} @endif</p>
                @if ($testing) <p class="note">{{ __('Test key: no money moves, and only administrators see this button.') }}</p> @endif
                <x-input name="key" type="password" :label="__('Secret key')" wire:model="key" autocomplete="off" placeholder="sk_live_…" />
                <div class="flex flex-wrap gap-3"><button class="button" wire:loading.attr="disabled">{{ __('Test and save') }}</button>
                    @if ($end) <button type="button" class="button-plain" wire:click="forgetKey" wire:confirm="{{ __('Remove the key from the site?') }}">{{ __('Remove') }}</button> @endif</div>
            </form>
            <section class="card">
                <h2>{{ __('Where to find this') }}</h2>
                <ol class="mt-3 list-decimal space-y-2 ps-5">
                    <li>{{ __('Open an account of the family on') }} <a class="link" href="https://dashboard.paystack.com" rel="noopener" target="_blank" dir="ltr">dashboard.paystack.com</a>{{ __(', and let Paystack verify it.') }}</li>
                    <li>{{ __('Do you already have an account there that other sites use? It can be used here too. Copy its key, and do not make a new one, because the old key then stops working for the other sites.') }}</li>
                    <li>{{ __('Open Developers there and copy the secret key. Start with the test key, and pay once to see that it works.') }}</li>
                    <li>{{ __('You can leave out the webhook URL. A book also opens when the payer comes back to this site or opens the page My family books. If the field there is empty, you can write this address, so that it opens even sooner:') }} <bdi class="block font-semibold wrap-anywhere" dir="ltr">{{ route('paystack') }}</bdi> <strong>{{ __('If another address is already there, do not replace it. Another site needs it.') }}</strong></li>
                    <li>{{ __('When Paystack has verified the account, save the live key here.') }}</li>
                </ol>
                <p class="mt-3 text-soft">{{ __('The key is stored encrypted and is never shown again. Paystack keeps a fee from each payment.') }}</p>
            </section>
        </div>
    </div>

    <h2 class="mt-12">{{ __('Payments') }}</h2>
    <dl class="mt-4 grid gap-4 sm:grid-cols-3">
        @foreach ([__('Books paid') => number_format($sold), __('Through Paystack') => FundEntry::money($online), __('Written down by hand') => FundEntry::money($byHand)] as $text => $sum)
            <div class="card flex flex-col-reverse justify-end p-4!"><dt class="text-sm text-soft">{{ $text }}</dt><dd class="display text-3xl wrap-anywhere"><bdi>{{ $sum }}</bdi></dd></div>
        @endforeach
    </dl>
    <details class="card mt-6 max-w-2xl" wire:ignore.self>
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
    @if ($orders->isEmpty()) <p class="note mt-6 max-w-2xl">{{ __('Nobody has paid for a book yet.') }}</p> @endif
    <ul class="mt-6 divide-y divide-line border-y border-line">
        @foreach ($orders as $order)
            <li class="py-4" wire:key="order-{{ $order->id }}">
                <div class="flex flex-wrap items-baseline gap-x-5 gap-y-1">
                    <bdi class="w-28">{{ $order->paid_at->timezone(config('family.timezone'))->format('d/m/Y') }}</bdi>
                    <span class="min-w-48 flex-1"><bdi class="font-semibold">{{ $order->user?->name ?? __('Someone who left') }}</bdi><span class="block text-soft"><bdi>{{ $order->title() }}</bdi></span></span>
                    <bdi class="font-semibold">{{ FundEntry::money($order->amount) }}</bdi>
                </div>
                <p class="mt-1 text-sm wrap-anywhere text-soft">{{ $order->by === BookOrder::HAND ? __('Written by :name', ['name' => $order->givenBy?->name ?? __('Someone who left')]) : 'Paystack' }}@if ($order->test) ({{ __('test, no money') }})@endif. <bdi>{{ $order->reference }}</bdi>@if ($order->note). <bdi>{{ $order->note }}</bdi>@endif</p>
                @if ($order->isOpen())
                    <p class="flex flex-wrap items-center gap-x-5 text-sm">{{ __('Open until :day', ['day' => $order->lastDay()]) }}
                        <button type="button" class="link min-h-11 cursor-pointer" wire:click="close({{ $order->id }})" wire:confirm="{{ __('Close this book for them? The line stays in the list. To give money back, use Paystack.') }}">{{ __('Close the book') }}</button></p>
                @else <p class="text-sm text-soft">{{ __('Closed') }}</p> @endif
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
</x-admin>
