<?php

namespace App\Livewire\Admin;

use App\Models\BookOrder;
use App\Models\Person;
use App\Models\User;
use App\Support\Paystack;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

/** What a family book costs, the Paystack account that receives the money, and every payment. */
class Books extends Component
{
    use ForAdmins, WithPagination;

    /** @var array<string, string> the price by how much of the family is in the book */
    public array $prices = [];

    public string $days = '';

    public string $key = '';

    public string $problem = '';

    /** A payment that came in another way, such as cash. */
    public string $email = '';

    public ?int $person = null;

    public string $amount = '';

    public string $note = '';

    public function mount(): void
    {
        foreach (BookOrder::LEVELS as $level) {
            $this->prices[$level] = (string) config("family.book.$level");
        }
        $this->days = (string) config('family.book.days');
    }

    public function savePrices(): void
    {
        $this->prices = array_map(fn ($price) => preg_replace('/[\s,]+/', '', (string) $price), array_intersect_key($this->prices, array_flip(BookOrder::LEVELS)));
        $this->validate(['prices' => 'required|array:'.implode(',', BookOrder::LEVELS), 'prices.*' => ['required', 'regex:/^[0-9]{1,7}$/'], 'days' => 'required|integer|between:1,3650'],
            ['prices.*.regex' => __('Write the amount in whole numbers, for example 25,000.')]);
        $this->keep(['family.book.days' => (int) $this->days] + array_combine(array_map(fn ($level) => "family.book.$level", array_keys($this->prices)), array_map('intval', array_values($this->prices))));
    }

    /** A key is only kept when Paystack accepts it. */
    public function saveKey(): void
    {
        $this->problem = '';
        $this->key = trim($this->key);
        $this->validate(['key' => ['required', 'string', 'max:200', 'regex:/^(sk|rk)_(test|live)_[A-Za-z0-9_]+$/']], ['key.regex' => __('This is not a secret key of Paystack. It starts with sk_live_ or sk_test_.')]);

        try {
            Paystack::check($this->key);
        } catch (RuntimeException $e) {
            $this->problem = $e->getMessage();

            return;
        }
        $this->keep(['family.paystack.key' => $this->key]);
        $this->done = __('Saved. The key works.');
        $this->key = '';
    }

    public function forgetKey(): void
    {
        $this->keep(['family.paystack.key' => null]);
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

    /** For a payment that was given back or written down by mistake. The line stays. */
    public function close(int $id): void
    {
        BookOrder::paid()->where('until', '>', now())->findOrFail($id)->update(['until' => now()]);
        $this->done = __('The book is closed for them.');
    }

    public function render()
    {
        $real = fn () => BookOrder::paid()->where('test', false);

        return view('livewire.admin.books', [
            'labels' => BookOrder::levels(),
            'end' => Paystack::ready() ? mb_substr(config('family.paystack.key'), -4) : null,
            'testing' => Paystack::testing(),
            'online' => (int) $real()->where('by', BookOrder::PAYSTACK)->sum('amount'),
            'byHand' => (int) $real()->where('by', BookOrder::HAND)->sum('amount'),
            'sold' => $real()->count(),
            'orders' => BookOrder::paid()->with(['user', 'person', 'givenBy'])->latest('paid_at')->latest('id')->paginate(25),
        ])->title(__('Paid family books'));
    }
}
