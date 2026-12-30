<?php

namespace App\Livewire;

use App\Models\Person;
use Livewire\Attributes\Modelable;
use Livewire\Component;

/** A box for finding one person by name. The value is the id of the chosen record. */
class PersonPicker extends Component
{
    #[Modelable]
    public ?int $value = null;

    public string $label = '';

    public string $search = '';

    public function choose(int $id): void
    {
        $this->value = Person::visibleTo(auth()->user())->findOrFail($id)->id;
        $this->search = '';
    }

    public function clear(): void
    {
        $this->value = null;
    }

    public function render()
    {
        $searching = trim($this->search) !== '';
        $found = Person::visibleTo(auth()->user())->search($this->search)->with('parents.parents');

        return view('livewire.person-picker', [
            'chosen' => $this->value ? Person::with('parents')->find($this->value) : null,
            'total' => $searching ? $found->count() : 0,
            'people' => $searching ? $found->orderBy('name')->orderBy('record_no')->limit(8)->get() : collect(),
        ]);
    }
}
