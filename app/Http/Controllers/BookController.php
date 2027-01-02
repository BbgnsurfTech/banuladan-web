<?php

namespace App\Http\Controllers;

use App\Models\BookOrder;
use App\Models\Person;
use App\Support\Paystack;
use App\Support\Report\Book;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use RuntimeException;

/** The family book of one house, to print or to send to an elder. It is paid for before it opens, unless its price is 0. */
class BookController
{
    public function download(Request $request, Person $person): Response|RedirectResponse
    {
        $this->needsBook($person);
        if (BookOrder::price($person) > 0 && ! BookOrder::open($request->user(), $person)) {
            return $this->back($person, __('This book opens once it is paid.'));
        }
        $name = Str::slug(config('family.name').' '.($person->name_hidden ? $person->record_no : $person->name)) ?: 'family';

        $book = Book::pdf($person, $request->boolean('large'));

        // With the length, the page can show how much has arrived.
        return response($book)->header('Content-Type', 'application/pdf')->header('Content-Length', (string) strlen($book))
            ->header('Content-Disposition', 'attachment; filename="'.$name.'.pdf"')->header('Cache-Control', 'no-store, private');
    }

    public function pay(Request $request, Person $person): RedirectResponse
    {
        $this->needsBook($person);
        $user = $request->user();
        // Nobody pays twice because the answer to the first payment got lost.
        BookOrder::settleFor($user);
        if (BookOrder::price($person) < 1 || BookOrder::open($user, $person)) {
            return redirect()->route('books')->with('told', __('This book is open already. You do not have to pay.'));
        }
        if (! Paystack::ready() || (Paystack::testing() && ! $user->isAdmin())) {
            return $this->back($person, __('Paying on the site is not open yet.'));
        }

        $order = BookOrder::begin($user, $person);
        try {
            return redirect()->away(Paystack::start($order, $user->email));
        } catch (RuntimeException $e) {
            return $this->back($person, $e->getMessage());
        }
    }

    /** Paystack sends the payer back here. */
    public function paid(Request $request): RedirectResponse
    {
        $order = BookOrder::where('user_id', $request->user()->id)->where('reference', (string) $request->string('reference'))->firstOrFail();
        $paid = rescue(fn () => $order->settle(), false, report: false);

        return $paid ? redirect()->route('books')->with('told', __('Thank you. Your book is open, and the receipt is in your email.'))
            : redirect()->route('books')->with('trouble', __('The payment has not arrived yet. If you have paid, this page opens the book as soon as Paystack confirms it.'));
    }

    /** Paystack also tells the site by itself. The message is only a hint to ask Paystack, so it needs no secret and nothing in it is believed. */
    public function told(Request $request): Response
    {
        $reference = $request->json('data.reference');
        $order = is_string($reference) ? BookOrder::whereNull('paid_at')->where('reference', $reference)->first() : null;
        try {
            $order?->settle();
        } catch (RuntimeException) {
            return response('', 503); // Paystack tries again later
        }

        return response('');
    }

    private function needsBook(Person $person): void
    {
        abort_if($person->concealed() || ! $person->children()->exists(), 404);
    }

    private function back(Person $person, string $told): RedirectResponse
    {
        return redirect()->to(route('branches.show', $person).'#book')->with('trouble', $told);
    }
}
