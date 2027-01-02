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

    /** The record numbers from the start of the tree down to the person who was chosen there, with dots between them. */
    #[Url]
    public string $line = '';

    /** The name chosen in the search box. */
    public ?int $find = null;

    public function updatedFind(?int $id): void
    {
        if ($id && $person = Person::visibleTo(auth()->user())->find($id)) {
            $this->redirectRoute('tree.whole', ['from' => $person->record_no], navigate: true);
        }
        $this->find = null;
    }

    /** @return int[] the ids of that line, and nothing when it is not one of parents and their children */
    private function chosen(Kinship $kinship): array
    {
        $numbers = array_slice(explode('.', $this->line), 0, 60);
        $ids = Person::whereIn('record_no', array_filter($numbers, 'ctype_digit'))->pluck('id', 'record_no');
        $line = array_map(fn (string $number) => $ids[$number] ?? 0, $numbers);
        foreach ($line as $at => $id) {
            if (! $id || ($at && ! in_array($id, $kinship->families()[$line[$at - 1]] ?? [], true))) {
                return [];
            }
        }

        return $line;
    }

    public function render(Kinship $kinship, WholeTree $tree)
    {
        $founder = $kinship->founder() ?? $kinship->root();
        $line = $this->chosen($kinship);
        $start = $line[0] ?? ($this->from ? Person::where('record_no', $this->from)->value('id') : null) ?? $founder;
        $people = $start ? $tree->of($start, $line) : [];

        $last = count($line) > 1 ? (int) last(explode('.', $this->line)) : null;

        return view('livewire.show-whole-tree', [
            'people' => $people,
            'whole' => $start === $founder && count($line) < 2,
            'name' => ($last ? collect($people)->firstWhere(0, $last)[2] : $people[0][2] ?? ''),
            'last' => $last,
            'marks' => array_values(array_filter([auth()->user()->person?->record_no, $last])),
            'file' => (Str::slug(config('family.name')) ?: 'family').'-tree',
        ])->title(__('The family at a glance'));
    }
}
