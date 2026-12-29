<?php

namespace App\Livewire;

use App\Models\Person;
use App\Support\Kinship;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;

/** The tree as an outline that opens one name at a time. It starts from the whole family, never from one house. */
class FamilyTree extends Component
{
    /** The record number to open the tree at, for example from a person's page. */
    #[Url]
    public ?int $show = null;

    /** @var int[] ids of the names whose children are showing */
    public array $open = [];

    public ?int $marked = null;

    public function mount(): void
    {
        $person = $this->show ? Person::where('record_no', $this->show)->first() : null;
        $person ? $this->reveal($person->id) : $this->open = array_filter([app(Kinship::class)->root()]);
    }

    public function toggle(int $id): void
    {
        $this->open = in_array($id, $this->open, true) ? array_values(array_diff($this->open, [$id])) : [...$this->open, $id];
    }

    public function showMe(): void
    {
        if ($id = auth()->user()->person_id) {
            $this->reveal($id);
            $this->js("document.querySelector('[data-marked]')?.scrollIntoView({block: 'center'})");
        }
    }

    private function reveal(int $id): void
    {
        $kinship = app(Kinship::class);
        $this->marked = $id;
        $this->open = $kinship->line($id, $kinship->root());
    }

    public function render()
    {
        $root = app(Kinship::class)->root();
        // Someone who married in, or whose parents are not recorded, has a line that starts elsewhere.
        $top = $this->marked && $this->open && ! in_array($root, $this->open, true) ? $this->open[0] : $root;

        return view('livewire.family-tree', [
            'top' => $top ? Person::withCount('children')->find($top) : null,
            'children' => $this->children(),
        ])->title(__('Family tree'));
    }

    /** @return Collection<int, Collection<int, Person>> the children of every open name, in as few questions to the database as possible */
    private function children(): Collection
    {
        return Person::whereIn('id', $this->open)
            ->with(['children' => fn ($q) => $q->withCount('children')])->get()
            ->mapWithKeys(fn (Person $person) => [$person->id => $person->children]);
    }
}
