@props(['ended' => false])
{{-- The way back to a book that the reader has paid for, on the pages they open most. With "ended" it stays there after the time to download is over. --}}
@php($book = App\Models\BookOrder::paid()->where('user_id', auth()->id())->when(! $ended, fn ($q) => $q->where('until', '>', now())->has('person'))->with('person')->latest('until')->latest('id')->first())
@if ($book)
    <a href="{{ route('books') }}" {{ $attributes->class('card flex items-center gap-3 py-3! hover:bg-tint active:bg-tint') }}>
        <span class="grid size-11 flex-none place-items-center rounded-2xl bg-tint text-link"><x-icon name="books" /></span>
        <span class="min-w-0 flex-1"><span class="block font-semibold">{{ __('My family books') }}</span><span class="block wrap-anywhere text-soft">{{ $book->title() }}. {{ $book->isOpen() ? __('You can download it until :day.', ['day' => $book->lastDay()]) : __('The time to download it is over.') }}</span></span>
        <x-icon name="next" class="size-5! text-soft rtl:-scale-x-100" />
    </a>
@endif
