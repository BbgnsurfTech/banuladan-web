<?php

namespace App\Livewire;

use App\Livewire\Concerns\Tells;
use App\Models\BookOrder;
use Livewire\Component;

/** The family books that the reader has paid for, each with its receipt. */
class Books extends Component
{
    use Tells;

    public function mount(): void
    {
        BookOrder::settleFor(auth()->user());
    }

    public function again(): void
    {
        BookOrder::settleFor(auth()->user());
    }

    public function render()
    {
        $mine = fn () => BookOrder::where('user_id', auth()->id())->with('person');

        return view('livewire.books', [
            'orders' => $mine()->paid()->latest('paid_at')->latest('id')->limit(100)->get(),
            'started' => $mine()->whereNull('paid_at')->where('created_at', '>', now()->subHours(3))->exists(),
        ])->title(__('My family books'));
    }
}
