<?php

namespace App\Livewire\Admin;

use App\Models\BookOrder;
use App\Support\Paystack;
use Livewire\Component;
use RuntimeException;

/** What a family book costs, and the Paystack account that receives the money. The payments are on the page of Sales. */
class Books extends Component
{
    use ForAdmins;

    /** @var array<string, string> the price by how much of the family is in the book */
    public array $prices = [];

    public string $days = '';

    public string $key = '';

    public string $problem = '';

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

    public function render()
    {
        return view('livewire.admin.books', [
            'labels' => BookOrder::levels(),
            'end' => Paystack::ready() ? mb_substr(config('family.paystack.key'), -4) : null,
            'testing' => Paystack::testing(),
        ])->title(__('Paid family books'));
    }
}
