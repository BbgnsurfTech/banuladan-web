<?php

namespace App\Livewire\Admin;

use App\Models\BookOrder;
use App\Models\Person;
use App\Models\User;
use App\Support\Paystack;
use App\Support\Report\SalesSheet;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

/** How many family books were paid, how much money came in, and every payment behind these numbers. */
class Sales extends Component
{
    use ForAdmins, WithPagination;

    /** How long a payment that was started and never arrived stays on the page. */
    private const DAYS = 30;

    #[Url]
    public string $year = '';

    public string $problem = '';

    /** A payment that came in another way, such as cash. */
    public string $email = '';

    public ?int $person = null;

    public string $amount = '';

    public string $note = '';

    public function updatedYear(): void
    {
        $this->resetPage();
    }

    /** Opens a book for someone who paid in cash or straight into the account. */
    public function give(): void
    {
        $this->email = mb_strtolower(trim($this->email));
        $this->amount = preg_replace('/[\s,]+/', '', $this->amount);
        $this->validate(['email' => 'required|email', 'person' => 'required|exists:people,id', 'amount' => ['required', 'regex:/^[0-9]{1,7}$/'], 'note' => 'nullable|string|max:300'],
            ['amount.regex' => __('Write the amount in whole numbers, for example 25,000.')]);
        $user = User::where('email', $this->email)->first();
        $person = Person::findOrFail($this->person);
        if (! $user?->isMember()) {
            throw ValidationException::withMessages(['email' => __('No member has this email address.')]);
        }
        if (! $person->children()->exists()) {
            throw ValidationException::withMessages(['person' => __('This person has no children in the record, so there is no book of their house.')]);
        }

        BookOrder::begin($user, $person, (int) $this->amount)->pay(['by' => BookOrder::HAND, 'given_by_id' => auth()->id(), 'note' => trim($this->note) ?: null]);
        $this->reset('email', 'person', 'amount', 'note');
        $this->resetPage();
        $this->done = __('The book is open for them, and they get a receipt by email.');
    }

    /** For money that was given back, or a payment written down by mistake. The line stays. */
    public function cancel(int $id): void
    {
        BookOrder::paid()->whereNull('cancelled_at')->findOrFail($id)->cancel(auth()->user());
        $this->done = __('This payment no longer counts, and the book is closed for them.');
    }

    public function restore(int $id): void
    {
        BookOrder::paid()->whereNotNull('cancelled_at')->findOrFail($id)->restore();
        $this->done = __('This payment counts again.');
    }

    /** Someone may have paid and never come back to the site, so the sale would be missing here. */
    public function ask(int $id): void
    {
        $order = BookOrder::whereNull('paid_at')->findOrFail($id);
        try {
            $order->settle() ? $this->done = __('It was paid. The book is open for them, and the sale is counted.') : $this->problem = __('Paystack says that this was not paid.');
        } catch (RuntimeException $e) {
            $this->problem = $e->getMessage();
        }
    }

    public function excel()
    {
        $file = SalesSheet::make();

        return response()->streamDownload(fn () => print ($file), 'book-sales-'.now(config('family.timezone'))->format('Y-m-d').'.xlsx');
    }

    public function render()
    {
        $zone = config('family.timezone');
        $first = BookOrder::paid()->min('paid_at');
        $years = range((int) now($zone)->format('Y'), (int) Carbon::parse($first ?? now())->timezone($zone)->format('Y'));
        $year = in_array((int) $this->year, $years, true) ? (int) $this->year : null;
        $start = $year ? Carbon::create($year, 1, 1, 0, 0, 0, $zone) : null;
        $paid = fn () => BookOrder::paid()->when($start, fn ($query) => $query->where('paid_at', '>=', $start->copy()->utc())->where('paid_at', '<', $start->copy()->addYear()->utc()));

        // The months are counted here, because a payment late in the evening belongs to the day it has in the time zone of the family.
        $sales = $paid()->counted()->latest('paid_at')->get(['id', 'amount', 'level', 'by', 'paid_at']);
        $sum = fn ($group) => ['count' => $group->count(), 'amount' => (int) $group->sum('amount')];

        return view('livewire.admin.sales', [
            'labels' => BookOrder::levels(),
            'years' => $years,
            'total' => $sum($sales),
            'month' => $sum(BookOrder::counted()->where('paid_at', '>=', now($zone)->startOfMonth()->utc())->get(['amount'])),
            'months' => $sales->groupBy(fn (BookOrder $order) => $order->paid_at->timezone($zone)->format('m/Y'))->map($sum),
            'levels' => $sales->groupBy('level')->map($sum),
            'ways' => $sales->groupBy('by')->map($sum),
            'orders' => $paid()->with(['user', 'person', 'givenBy', 'cancelledBy'])->latest('paid_at')->latest('id')->paginate(25),
            'unfinished' => Paystack::ready() ? BookOrder::whereNull('paid_at')->where('created_at', '>', now()->subDays(self::DAYS))->with(['user', 'person'])->latest('id')->limit(10)->get() : collect(),
        ])->title(__('Book sales'));
    }
}
