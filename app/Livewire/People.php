<?php

namespace App\Livewire;

use App\Models\Person;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class People extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        return view('livewire.people', [
            'people' => Person::visibleTo(auth()->user())->search($this->search)->with('parents')->orderBy('position')->paginate(24),
        ])->title(__('Family record'));
    }
}
