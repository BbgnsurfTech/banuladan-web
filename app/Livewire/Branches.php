<?php

namespace App\Livewire;

use App\Models\Person;
use App\Support\FrontPage;
use App\Support\Kinship;
use Livewire\Component;

/** The branches of the family, by name. Each one gets the same card and the same page, and none is marked as the reader's own. */
class Branches extends Component
{
    public function render(Kinship $kinship)
    {
        $branches = FrontPage::load()->branches()->sortBy(fn (Person $branch) => $branch->displayName(), SORT_NATURAL | SORT_FLAG_CASE)->values();

        return view('livewire.branches', [
            'branches' => $branches,
            'root' => ($root = Person::has('children')->find($kinship->root())) && ! $root->concealed() ? $root : null,
            'names' => $branches->mapWithKeys(fn (Person $branch) => [$branch->id => count($kinship->descendants($branch->id)) + 1]),
        ])->title(__('Branches of the family'));
    }
}
