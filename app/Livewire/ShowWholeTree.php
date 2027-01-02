<?php

namespace App\Livewire;

use App\Models\Person;
use App\Support\Kinship;
use App\Support\WholeTree;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;

/** A family at a glance, to zoom in and out, and to save or share as a picture or a PDF. resources/js/whole-tree.js draws it. */
class ShowWholeTree extends Component
{
    /** The record number of the person it starts from. Without one it starts from the founder of the whole family. */
    #[Url]
    public ?int $from = null;

    /** The record number of the person who was chosen in the tree, to find them again in the drawing. */
    #[Url]
    public ?int $mark = null;

    /** The name chosen in the search box. */
    public ?int $find = null;

    public function updatedFind(?int $id): void
    {
        if ($id && $person = Person::visibleTo(auth()->user())->find($id)) {
            $this->redirectRoute('tree.whole', ['from' => $person->record_no], navigate: true);
        }
        $this->find = null;
    }

    public function render(Kinship $kinship, WholeTree $tree)
    {
        $founder = $kinship->founder() ?? $kinship->root();
        $start = ($this->from ? Person::where('record_no', $this->from)->value('id') : null) ?? $founder;
        $people = $start ? $tree->of($start) : [];

        return view('livewire.show-whole-tree', [
            'people' => $people,
            'whole' => $start === $founder,
            'name' => $people[0][2] ?? '',
            'marks' => array_values(array_filter([auth()->user()->person?->record_no, $this->mark])),
            'file' => (Str::slug(config('family.name')) ?: 'family').'-tree',
        ])->title(__('The family at a glance'));
    }
}
