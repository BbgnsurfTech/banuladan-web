@use('App\Models\BookOrder')
@use('App\Models\FundEntry')
@use('App\Support\Paystack')
@props(['person', 'title', 'text'])
@php($price = BookOrder::price($person))
@php($order = $price ? BookOrder::open(auth()->user(), $person) : null)
<section id="book" {{ $attributes->class('card scroll-mt-24') }}>
    <h2>{{ $title }}</h2>
    <p class="mt-2">{{ $text }}</p>
    <p class="mt-2">{{ __('Inside: a summary in numbers, the tree as a picture, faces of members who agreed, and every name.') }}</p>
    @if (! $price || $order)
        <x-book-links :$person />
        @if ($order) <p class="mt-3 font-semibold">{{ __('Paid. You can download it until :day.', ['day' => $order->lastDay()]) }}</p> @endif
    @else
        <p class="display mt-4 text-3xl"><bdi>{{ FundEntry::money($price) }}</bdi></p>
        <p class="text-soft">{{ __('After paying you can download it for :days days, also in large letters.', ['days' => config('family.book.days')]) }}</p>
        @if (Paystack::ready() && (! Paystack::testing() || auth()->user()->isAdmin()))
            <form method="post" action="{{ route('branches.pay', $person) }}" class="mt-4">@csrf<button class="button">{{ __('Pay and download') }}</button></form>
            <p class="mt-3 text-sm text-soft">{{ __('You pay by card, bank transfer or USSD on the page of Paystack. The site never sees your card.') }}</p>
            @if (Paystack::testing()) <p class="note mt-3">{{ __('Test key: no money moves, and only administrators see this button.') }}</p> @endif
        @else
            <p class="note mt-4">{{ __('Paying on the site is not open yet.') }} {{ __('An administrator can write down a payment that you made in another way.') }}</p>
        @endif
    @endif
    <p class="mt-3 text-sm text-soft">{{ __('The names are in the language you are reading now. Hidden names stay hidden in it.') }}</p>
    <p class="mt-1"><a class="link inline-flex min-h-11 items-center" href="{{ route('books') }}">{{ __('My family books') }}</a></p>
</section>
