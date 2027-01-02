<?php

namespace App\Livewire;

use App\Enums\LivingStatus;
use App\Models\Person;
use App\Support\Kinship;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The tree, with a picture or a drawn figure for everyone. On a wide screen each generation is a column. On a phone it is a
 * row that slides sideways, with the children of the chosen person in the row below.
 * It starts from the founder of the whole family, never from one house.
 */
class FamilyTree extends Component
{
    /** The record number to open the tree at, for example from a person's page. */
    #[Url]
    public ?int $show = null;

    /** @var int[] ids of the open names, from the first generation down. Each is a child of the one before. */
    public array $path = [];

    public ?int $marked = null;

    /** The name chosen in the search box. */
    public ?int $find = null;

    public function mount(): void
    {
        $person = $this->show ? Person::where('record_no', $this->show)->first() : null;
        $person ? $this->reveal($person->id) : $this->path = array_filter([$this->start()]);
    }

    /** Opens a name, or closes it with everything below it. */
    public function toggle(int $id): void
    {
        $at = array_search($id, $this->path, true);
        if ($at !== false) {
            $this->path = $at ? array_slice($this->path, 0, $at) : [$id];

            return;
        }

        foreach ($this->path as $level => $open) {
            if (Person::find($open)?->children()->whereKey($id)->exists()) {
                $this->path = [...array_slice($this->path, 0, $level + 1), $id];

                return;
            }
        }
    }

    public function updatedFind(?int $id): void
    {
        if ($id && Person::visibleTo(auth()->user())->whereKey($id)->exists()) {
            $this->reveal($id);
        }
        $this->find = null;
    }

    public function showMe(): void
    {
        if ($id = auth()->user()->person_id) {
            $this->reveal($id);
        }
    }

    private function start(): ?int
    {
        $kinship = app(Kinship::class);

        return $kinship->founder() ?? $kinship->root();
    }

    private function reveal(int $id): void
    {
        $kinship = app(Kinship::class);
        $line = $kinship->line($id, $kinship->root());
        // Someone who married in, or whose parents are not recorded, has a line that starts elsewhere.
        $at = array_search($this->start(), $line, true);
        $this->marked = $id;
        $this->path = $at ? array_slice($line, $at) : $line;
        $this->dispatch('tree-shown');
    }

    public function render()
    {
        $people = Person::whereIn('id', $this->path)
            ->with(['parents', 'children' => fn ($q) => $q->withCount('children')])->withCount('children')->get()->keyBy('id');
        $path = array_values(array_filter($this->path, fn ($id) => isset($people[$id])));
        $top = $people[$path[0] ?? 0] ?? null;
        $me = auth()->user()->person_id ? Person::with('parents.parents')->find(auth()->user()->person_id) : null;

        return view('livewire.family-tree', [
            'top' => $top,
            'me' => $me,
            'open' => $path,
            'whole' => $this->whole($path, $people),
            'columns' => $top ? $this->columns($top, $path, $people) : [],
        ])->title(__('Family tree'));
    }

    /**
     * Where "See the whole tree" starts: from the name that was chosen last. Someone without children is shown in the family of the parent.
     *
     * @return array<string, int> the record numbers for the address, and nothing when the founder is chosen
     */
    private function whole(array $path, Collection $people): array
    {
        $chosen = $people[end($path) ?: 0] ?? null;
        $from = collect($path)->reverse()->map(fn (int $id) => $people[$id])->first(fn (Person $person) => $person->children_count > 0);
        if (! $from || ($from->id === $this->start() && $chosen->is($from))) {
            return [];
        }

        return ['from' => $from->record_no] + ($chosen->is($from) ? [] : ['mark' => $chosen->record_no]);
    }

    /** @return array<int, array{title: string, people: Collection<int, Person>, after: ?Person}> */
    private function columns(Person $top, array $path, Collection $people): array
    {
        $founder = $top->id === $this->start();
        $titles = [$founder ? __('The founder') : __('The start of this line'), __('Children'), __('Grandchildren'), __('Great-grandchildren')];
        $columns = [['title' => $titles[0], 'people' => collect([$top]), 'after' => null]];

        foreach ($path as $level => $id) {
            if ($people[$id]->children->isEmpty() && $level > 1) {
                break;
            }
            $columns[] = ['title' => $titles[$level + 1] ?? __(':count generations down', ['count' => $level + 1]), 'people' => $people[$id]->children, 'after' => $people[$id]];
        }
        while (count($columns) < 3) {
            $columns[] = ['title' => $titles[count($columns)], 'people' => collect(), 'after' => null];
        }

        return $columns;
    }

    /** Whether the mark for those who belong to the family through the mother stands beside this name. */
    public static function mothers(Person $person): bool
    {
        return config('family.through') && ! $person->concealed() && (app(Kinship::class)->through($person->id)['by'] ?? '') === 'mother';
    }

    public static function late(Person $person): ?string
    {
        return $person->living_status === LivingStatus::Late && ! $person->concealed() ? __($person->sex === 'f' ? 'Late, female' : 'Late') : null;
    }
}
