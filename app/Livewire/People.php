<?php

namespace App\Livewire;

use App\Models\Person;
use App\Support\Kinship;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class People extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    /** Only those who belong through their "father" or "mother", or of whom it is "unknown" yet. */
    #[Url]
    public string $through = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedThrough(): void
    {
        $this->resetPage();
    }

    public function render(Kinship $kinship)
    {
        $through = config('family.through') ? $kinship->throughAll() : [];
        $people = Person::visibleTo(auth()->user())->search($this->search);
        if ($through && in_array($this->through, ['father', 'mother', 'unknown'], true)) {
            $people->whereIntegerInRaw('id', array_keys(array_filter($through, fn (array $one) => $this->through === (in_array($one['by'], ['father', 'mother'], true) ? $one['by'] : 'unknown'))));
        }
        $people = $people->with('parents')->orderBy('name')->orderBy('record_no')->paginate(24);
        $mothers = array_filter(array_intersect_key($through, array_flip($people->modelKeys())), fn (array $one) => $one['by'] === 'mother');

        return view('livewire.people', [
            'people' => $people,
            'mothers' => array_map(fn (array $one) => $one['who'], $mothers),
            'women' => Person::findMany(array_column($mothers, 'who'))->keyBy('id'),
        ])->title(__('Names'));
    }
}
