<?php

namespace App\Livewire;

use App\Models\Credit;
use Livewire\Component;

/** Thanks those who helped with the family book, the record and this site. */
class Credits extends Component
{
    public function mount(): void
    {
        if (config('family.credits_open')) {
            return;
        }
        $user = auth()->user();
        $user || abort(redirect()->guest(route('login')));
        $user->isMember() || abort(redirect()->route('waiting'));
        $user->needsTwoStep() && abort(redirect()->route('two-step'));
    }

    public function render()
    {
        return view('livewire.credits', ['parts' => Credit::byPart()])->title(__('Credits'));
    }
}
