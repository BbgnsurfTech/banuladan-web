<?php

namespace App\Livewire;

use App\Models\Person;
use Livewire\Component;

class ShowPerson extends Component
{
    public Person $person;

    public function render()
    {
        $this->person->load('parents', 'children', 'names', 'citations.source', 'possibleDuplicateOf');

        return view('livewire.show-person', ['spouses' => $this->person->spouses()])->title($this->person->displayName());
    }
}
