@use('App\Models\FundEntry')
<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <h1>{{ __('My family books') }}</h1>
        <p class="mt-3 max-w-2xl text-lg">{{ __('The books you have paid for, to download again, and your receipts.') }}</p>
    </div>
</section>
<x-relief />
<div class="mx-auto max-w-page px-4 py-10">
    @if ($started)
        <div class="note mb-6 max-w-2xl"><p>{{ __('You started a payment that has not arrived yet. If you have paid, look again in a few minutes. Do not pay twice.') }}</p>
            <button type="button" class="link min-h-11 cursor-pointer" wire:click="again">{{ __('Look again') }}</button></div>
    @endif
    @if ($orders->isEmpty()) <p class="note max-w-2xl">{{ __('You have no book yet. Open the page of a branch or a house, and go to Family book.') }}</p> @endif
    <ul class="grid gap-5 lg:grid-cols-2">
        @foreach ($orders as $order)
            <li class="card" wire:key="order-{{ $order->id }}">
                <h2 class="wrap-anywhere">{{ $order->title() }}</h2>
                @if ($order->isOpen())
                    <p class="mt-1">{{ __('You can download it until :day.', ['day' => $order->lastDay()]) }}</p>
                    @unless ($order->person->concealed()) <x-book-links :person="$order->person" /> @endunless
                @else <p class="mt-1 text-soft">{{ __('The time to download it is over.') }}</p>
                    @if ($order->person && ! $order->person->concealed()) <p class="mt-3"><a class="button-plain" href="{{ route('branches.show', $order->person) }}#book">{{ __('Get this book again') }}<span class="sr-only"> {{ $order->title() }}</span></a></p> @endif
                @endif
                <dl class="facts mt-5 border-t border-line pt-4 text-sm">
                    <dt class="text-soft">{{ __('Paid') }}</dt><dd><bdi>{{ FundEntry::money($order->amount) }}</bdi></dd>
                    <dt class="text-soft">{{ __('Day') }}</dt><dd><bdi>{{ $order->paid_at->timezone(config('family.timezone'))->format('d/m/Y') }}</bdi></dd>
                    <dt class="text-soft">{{ __('Receipt number') }}</dt><dd class="wrap-anywhere"><bdi>{{ $order->reference }}</bdi></dd>
                </dl>
            </li>
        @endforeach
    </ul>
    <p class="mt-8"><a class="button-plain" href="{{ route('branches') }}">{{ __('Look for a book') }}</a></p>
</div>
</div>
