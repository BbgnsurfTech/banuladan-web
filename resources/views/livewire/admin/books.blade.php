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
    <p class="mt-8"><a class="link inline-flex min-h-11 items-center" href="{{ route('admin.sales') }}">{{ __('See what was sold and who paid') }}</a></p>
</x-admin>
