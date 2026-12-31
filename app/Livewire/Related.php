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

        $people = Person::with('parents')->findMany($ids)->keyBy('id');
        $founder = $ids->isNotEmpty() && ($id = $kinship->founder()) ? Person::find($id) : null;

        return view('livewire.related', [
            'one' => $first,
            'two' => $second,
            'married' => $ready && $kinship->married($first->id, $second->id),
            'term' => $ready ? $kinship->term($first->id, $second->id) : null,
            'back' => $ready ? $kinship->term($second->id, $first->id) : null,
            'links' => $links,
            'terms' => array_map(fn ($link) => $kinship->linkTerm($link, $second->id), $links),
            'gap' => $links ? $kinship->gap($links[0], $first->id, $second->id) : null,
            'people' => $people,
            'places' => $founder ? $people->map(fn (Person $person) => $this->place($kinship, $person, $founder)) : collect(),
        ])->title(__('How are we related?'));
    }

    /** Where someone stands under the founder, for example "Grandson of the founder". Null for those outside that line. */
    private function place(Kinship $kinship, Person $person, Person $founder): ?string
    {
        $link = $kinship->links($founder->id, $person->id)[0] ?? null;

        if (! $link || $link['up'] || ! $link['down'] || $person->concealed()) {
            return null;
        }

        return app()->getLocale() === 'en'
            ? ucfirst($kinship->linkTerm($link, $person->id)).' of '.$founder->displayName()
            : __('Generation :count below :name', ['count' => $link['down'], 'name' => $founder->displayName()]);
    }
}
