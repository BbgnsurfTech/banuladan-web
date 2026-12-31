<?php

namespace App\Livewire;

use App\Enums\Audience;
use App\Enums\Field;
use App\Enums\Level;
use App\Livewire\Concerns\InDirectory;
use App\Livewire\Concerns\Tells;
use App\Models\Profile;
use App\Models\Talent;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** The part of My page where a member writes about their work, education and skills. */
class MyWork extends Component
{
    use InDirectory, Tells;

    /** The most skills that can be written before saving. */
    public const LINES = 15;

    /** The form that is open: work, education, skill or none. */
    #[Locked]
    public string $kind = '';

    #[Locked]
    public ?int $editing = null;

    public array $entry = [];

    /** @var array<string, string> skills are written several at once */
    public array $names = [];

    public bool $advises = false;

    public string $advice = '';

    public function mount(): void
    {
        $this->advises = (bool) auth()->user()->profile?->advises;
        $this->advice = (string) auth()->user()->profile?->advice;
    }

    public function write(string $kind): void
    {
        abort_unless(in_array($kind, Talent::KINDS, true), 404);
        $this->leave();
        $this->kind = $kind;
        $this->entry = ['name' => '', 'field' => '', 'level' => '', 'place' => '', 'town' => '', 'from_year' => '', 'to_year' => '', 'current' => $kind === 'work', 'audience' => Audience::Members->value];
        if ($kind === 'skill') {
            $this->addName();
        }
    }

    public function edit(int $id): void
    {
        $talent = $this->mine()->findOrFail($id);
        $this->write($talent->kind);
        $this->names = [];
        $this->editing = $talent->id;
        foreach ($this->entry as $part => $empty) {
            $value = $talent->getAttributes()[$part] ?? '';
            $this->entry[$part] = $part === 'current' ? $talent->current : (string) $value;
        }
    }

    public function leave(): void
    {
        $this->reset('kind', 'editing', 'entry', 'names');
        $this->resetValidation();
    }

    public function addName(): void
    {
        if (count($this->names) < self::LINES) {
            $this->names['n'.bin2hex(random_bytes(4))] = '';
        }
    }

    public function dropName(string $line): void
    {
        unset($this->names[$line]);
        if (! $this->names) {
            $this->addName();
        }
        $this->resetValidation();
    }

    public function save(): void
    {
        abort_unless($this->kind && auth()->user()->person_id, 403);
        $clean = fn ($text) => trim(preg_replace('/\s+/u', ' ', (string) $text));
        $this->entry = array_map(fn ($value) => is_bool($value) ? $value : $clean($value), $this->entry);
        $this->names = array_map($clean, $this->names);
        $several = $this->names !== [];
        $year = 'nullable|integer|between:1930,'.now()->year;

        $this->validate([
            'entry.name' => $several ? 'nullable' : 'required|string|max:80',
            'names.*' => 'nullable|string|max:80',
            'entry.field' => ['required', Rule::enum(Field::class)],
            'entry.level' => $this->kind === 'education' ? ['required', Rule::enum(Level::class)] : 'nullable',
            'entry.place' => 'nullable|string|max:80',
            'entry.town' => 'nullable|string|max:80',
            'entry.from_year' => $year,
            'entry.to_year' => [...explode('|', $year), fn ($attribute, $value, $fail) => $this->entry['from_year'] !== '' && $value < $this->entry['from_year'] ? $fail(__('This year is before the first one.')) : null],
            'entry.current' => 'boolean',
            'entry.audience' => ['required', Rule::enum(Audience::class)],
        ], ['entry.field.required' => __('Choose what it is about.'), 'entry.level.required' => __('Choose the level.'), 'entry.from_year.*' => __('Write a year, such as 2015.'), 'entry.to_year.integer' => __('Write a year, such as 2015.'), 'entry.to_year.between' => __('Write a year, such as 2015.')]);

        $names = $several ? array_filter($this->names, filled(...)) : [$this->entry['name']];
        if (! $names) {
            throw ValidationException::withMessages(['names.'.array_key_first($this->names) => __('Write at least one skill.')]);
        }
        if (! $this->editing && $this->mine()->count() + count($names) > Talent::PER_MEMBER) {
            throw ValidationException::withMessages(['entry.name' => __('There is room for :count entries.', ['count' => Talent::PER_MEMBER])]);
        }

        $skill = $this->kind === 'skill';
        $data = ['kind' => $this->kind, 'field' => $this->entry['field'], 'audience' => $this->entry['audience']] + ($skill ? [] : [
            'level' => $this->kind === 'education' ? $this->entry['level'] : null,
            'place' => $this->entry['place'] ?: null,
            'town' => $this->entry['town'] ?: null,
            'from_year' => $this->entry['from_year'] ?: null,
            'to_year' => $this->entry['current'] ? null : ($this->entry['to_year'] ?: null),
            'current' => (bool) $this->entry['current'],
        ]);
        foreach ($names as $name) {
            // Writing the same skill again changes the one that is there.
            $talent = $this->editing ? $this->mine()->findOrFail($this->editing) : ($skill ? $this->mine()->where('kind', 'skill')->where('name_key', Talent::key($name))->first() : null);
            ($talent ?? new Talent(['user_id' => auth()->id()]))->fill(['name' => $name] + $data)->save();
        }
        $this->leave();
        $this->say(__('Saved.'));
    }

    public function remove(int $id): void
    {
        $this->mine()->findOrFail($id)->delete();
        $this->leave();
        $this->say(__('Removed.'));
    }

    public function saveAdvice(): void
    {
        $this->advice = trim($this->advice);
        $this->validate(['advises' => 'boolean', 'advice' => 'nullable|string|max:200']);
        Profile::updateOrCreate(['user_id' => auth()->id()], ['advises' => $this->advises, 'advice' => $this->advises ? ($this->advice ?: null) : null]);
        auth()->user()->unsetRelation('profile');
        $this->say(__('Saved.'));
    }

    private function mine()
    {
        return Talent::where('user_id', auth()->id());
    }

    /** What others wrote, so that the same thing is written the same way. Only what every member may read. */
    private function known(string $column): array
    {
        return Talent::where('audience', Audience::Members)->where('kind', $this->kind)->whereNotNull($column)->toBase()->distinct()->orderBy($column)->limit(300)->pluck($column)->unique(fn ($text) => Talent::key($text))->all();
    }

    public function render()
    {
        return view('livewire.my-work', [
            'person' => auth()->user()->person,
            'talents' => $this->mine()->inOrder()->get()->groupBy('kind'),
            'knownNames' => $this->kind ? $this->known('name') : [],
            'knownPlaces' => in_array($this->kind, ['work', 'education'], true) ? $this->known('place') : [],
        ]);
    }
}
