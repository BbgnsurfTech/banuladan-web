<?php

namespace App\Livewire;

use App\Models\Person;
use App\Support\Kinship;
use Livewire\Attributes\Url;
use Livewire\Component;

class Related extends Component
{
    #[Url]
    public ?int $first = null;

    #[Url]
    public ?int $second = null;

    public function mount(): void
    {
        $this->first ??= auth()->user()->person_id;
    }

    public function render(Kinship $kinship)
    {
        $first = $this->first ? Person::find($this->first) : null;
        $second = $this->second ? Person::find($this->second) : null;
        $ready = $first && $second;
        $links = $ready ? $kinship->links($first->id, $second->id) : [];
        $ids = collect($links)->flatMap(fn ($link) => [...$link['shared'], ...$link['first'], ...$link['second']])->unique();

        return view('livewire.related', [
            'one' => $first,
            'two' => $second,
            'married' => $ready && $kinship->married($first->id, $second->id),
            'term' => $ready ? $kinship->term($first->id, $second->id) : null,
            'links' => $links,
            'terms' => array_map(fn ($link) => $kinship->linkTerm($link, $second->id), $links),
            'people' => Person::findMany($ids)->keyBy('id'),
        ])->title(__('How are we related?'));
    }
}
