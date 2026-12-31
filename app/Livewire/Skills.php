<?php

namespace App\Livewire;

use App\Enums\Field;
use App\Livewire\Concerns\InDirectory;
use App\Models\Talent;
use App\Models\User;
use App\Support\Text;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Finds members by what they do, know and studied, and by where they work. By name, whichever house they are from. */
class Skills extends Component
{
    use InDirectory, WithPagination;

    /** How many entries a card shows before "and more". */
    private const SHOWN = 4;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $field = '';

    #[Url]
    public bool $advises = false;

    /** One workplace or one skill, chosen from the lists. */
    #[Url]
    public string $place = '';

    #[Url]
    public string $skill = '';

    #[Url]
    public string $list = 'people';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function show(string $list): void
    {
        $this->list = $list;
        $this->resetPage();
    }

    /** From the lists of workplaces and skills to the people behind one of them. */
    public function filter(string $what, string $key): void
    {
        abort_unless(in_array($what, ['place', 'skill'], true), 404);
        $this->reset('place', 'skill', 'search');
        $this->$what = $key;
        $this->show('people');
    }

    public function everything(): void
    {
        $this->reset('search', 'field', 'advises', 'place', 'skill');
        $this->resetPage();
    }

    /** @return string[] */
    private function words(): array
    {
        return array_values(array_filter(explode(' ', Text::fold($this->search)), filled(...)));
    }

    private function like(string $word): string
    {
        return '% '.addcslashes($word, '%_\\').'%';
    }

    private function people()
    {
        $viewer = auth()->user();
        $has = fn ($query, ?callable $that = null) => $query->whereHas('talents', fn ($q) => $that ? $that($q->seenBy($viewer)) : $q->seenBy($viewer));

        return $has(User::query())
            ->when(Field::tryFrom($this->field), fn ($q, $field) => $has($q, fn ($t) => $t->where('field', $field)))
            ->when($this->place !== '', fn ($q) => $has($q, fn ($t) => $t->where('kind', 'work')->where('place_key', $this->place)))
            ->when($this->skill !== '', fn ($q) => $has($q, fn ($t) => $t->where('name_key', $this->skill)))
            ->when($this->advises, fn ($q) => $q->whereHas('profile', fn ($p) => $p->where('advises', true)))
            ->when($this->words(), function ($q, $words) use ($has) {
                foreach ($words as $word) {
                    $has($q, fn ($t) => $t->where('search_text', 'like', $this->like($word)));
                }
            })
            ->join('people', 'people.id', '=', 'users.person_id')->orderBy('people.name')->orderBy('users.id')->select('users.*');
    }

    /** What fits the search first, then what they do now. */
    private function best(Collection $talents): Collection
    {
        $fits = fn (Talent $t) => (int) ($this->place !== '' && $t->kind === 'work' && $t->place_key === $this->place) + (int) ($this->skill !== '' && $t->name_key === $this->skill)
            + (int) ($this->field !== '' && $t->field->value === $this->field) + count(array_filter($this->words(), fn ($word) => str_contains($t->search_text, ' '.$word)));

        return $talents->sortByDesc($fits)->values();
    }

    /** Every workplace or skill with the number of people, by name. Two spellings that differ only in capitals and signs are one. */
    private function groups(string $list): Collection
    {
        $column = $list === 'places' ? 'place' : 'name';

        return Talent::seenBy(auth()->user())->when($list === 'places', fn ($q) => $q->where('kind', 'work')->whereNotNull('place'), fn ($q) => $q->whereIn('kind', ['work', 'skill']))
            ->when(Field::tryFrom($this->field), fn ($q, $field) => $q->where('field', $field))
            ->when($this->words(), function ($q, $words) {
                foreach ($words as $word) {
                    $q->where('search_text', 'like', $this->like($word));
                }
            })
            ->when($this->advises, fn ($q) => $q->whereHas('user.profile', fn ($p) => $p->where('advises', true)))
            ->toBase()->get(['user_id', $column, $column.'_key as key'])
            ->groupBy('key')->map(fn (Collection $same, $key) => ['key' => (string) $key, 'name' => $same->countBy($column)->sortDesc()->keys()->first(), 'people' => $same->unique('user_id')->count()])
            ->sortBy('key', SORT_NATURAL)->values();
    }

    public function render()
    {
        $viewer = auth()->user();
        $list = in_array($this->list, ['places', 'skills'], true) ? $this->list : 'people';
        $people = $list === 'people' ? $this->people()->with(['person.parents.parents', 'profile'])->paginate(18) : null;
        $talents = $people ? Talent::seenBy($viewer)->whereIn('user_id', $people->pluck('id'))->inOrder()->get()->groupBy('user_id')->map($this->best(...)) : collect();
        $chosen = $this->place !== '' ? Talent::seenBy($viewer)->where('kind', 'work')->where('place_key', $this->place)->value('place')
            : ($this->skill !== '' ? Talent::seenBy($viewer)->where('name_key', $this->skill)->value('name') : null);

        return view('livewire.skills', [
            'shown' => $list,
            'people' => $people,
            'talents' => $talents,
            'groups' => $people ? null : $this->groups($list),
            'chosen' => $chosen ?? ($this->place.$this->skill ?: null),
            'most' => self::SHOWN,
            'mine' => $viewer->talents()->exists(),
            'filtered' => $this->search !== '' || $this->field !== '' || $this->advises || $this->place !== '' || $this->skill !== '',
        ])->title(__('Skills and workplaces'));
    }
}
