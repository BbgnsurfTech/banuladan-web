<?php

namespace App\Livewire;

use App\Models\Credit;
use Livewire\Component;

/** Thanks those who helped with the family book, the record and this site. */
class Credits extends Component
{
    public function render()
    {
        return view('livewire.credits', ['parts' => Credit::byPart()])->title(__('Credits'));
    }
}
