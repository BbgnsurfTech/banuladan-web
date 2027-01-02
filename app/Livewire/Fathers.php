<?php

namespace App\Livewire;

use App\Livewire\Concerns\Tells;
use App\Models\ChangeRequest;
use App\Models\Person;
use App\Support\Kinship;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

/** Where custodians fill in a father who is missing, for all the children of one mother at once. */
class Fathers extends Component
{
    use Tells, WithPagination;

    /** The mother whose children are open. */
    public ?int $mother = null;

    /** @var array<int, int|string> the children he is the father of */
    public array $children = [];

    /** Someone already in the record, instead of a new name. */
    public ?int $father = null;

    public string $name = '';

    public bool $married = true;

    /** The name that the custodian has seen beside those who are called much the same. */
    public string $compared = '';

    public function boot(): void
    {
        abort_unless(auth()->user()?->decides(), 403);
    }

    /** @return array<int, int[]> the children without a father that this person may decide on, by their mother */
    public static function open(): array
    {
        $open = app(Kinship::class)->fatherless();
        $user = auth()->user();

        return $user->overseesAll() ? $open : array_intersect_key($open, array_flip($user->house()));
    }

    public function choose(int $mother): void
    {
        $this->close();
        $this->mother = $mother;
        $this->children = self::open()[$mother] ?? [];
    }

    public function close(): void
    {
        $this->reset('mother', 'children', 'father', 'name', 'married', 'compared');
        $this->resetValidation();
    }

    public function save(): void
    {
        $open = self::open()[$this->mother] ?? [];
        $children = array_intersect($open, array_map(intval(...), $this->children));
        $this->name = trim($this->name);
        $this->validate(['name' => 'nullable|string|max:255', 'father' => 'nullable|exists:people,id']);
        if (! $children) {
            throw ValidationException::withMessages(['children' => __('Choose at least one child.')]);
        }
        if (! $this->father && $this->name === '') {
            throw ValidationException::withMessages(['name' => __('Find him in the record, or write his name.')]);
        }
        if (! $this->father && $this->compared !== $this->name && $this->alike($this->name)->isNotEmpty()) {
            $this->compared = $this->name;

            return;
        }

        try {
            $him = ChangeRequest::recordFather($this->father ? ['person_id' => $this->father] : ['name' => $this->name], Person::findMany($children), Person::findOrFail($this->mother), $this->married);
        } catch (ValidationException $problem) {
            throw ValidationException::withMessages(['name' => $problem->getMessage()]);
        }
        $this->close();
        $this->say(__(':name is recorded as the father. Children: :count.', ['name' => $him->displayName(), 'count' => count($children)]));
    }

    private function alike(string $name)
    {
        return Person::visibleTo(auth()->user())->search($name)->where(fn ($q) => $q->where('sex', 'm')->orWhereNull('sex'))->with('parents.parents')->orderBy('record_no')->limit(6)->get();
    }

    public function render()
    {
        $open = self::open();
        $women = Person::whereIntegerInRaw('id', array_keys($open))->with('parents.parents', 'citations')->orderBy('name')->orderBy('record_no')->paginate(12);

        return view('livewire.fathers', [
            'women' => $women,
            'open' => $open,
            'names' => Person::findMany(array_merge(...array_values(array_intersect_key($open, array_flip($women->modelKeys())))))->keyBy('id'),
            'left' => count(array_merge(...array_values($open))),
            'alike' => $this->compared !== '' && $this->compared === trim($this->name) && ! $this->father ? $this->alike($this->name) : collect(),
        ])->title(__('Fathers to fill in'));
    }
}
