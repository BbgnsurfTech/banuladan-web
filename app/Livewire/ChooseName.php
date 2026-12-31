<?php

namespace App\Livewire;

use App\Enums\LivingStatus;
use App\Livewire\Concerns\Tells;
use App\Models\Claim;
use App\Models\Person;
use App\Support\Kinship;
use App\Support\Text;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * On the page of someone who waits: they look for themselves in the family tree, or for the closest relative above them who is there.
 * Nobody has confirmed who they are, so this shows names and parents and nothing else, and never a hidden name.
 */
class ChooseName extends Component
{
    use Tells;

    /** What the chosen person can be to them, and whose names are then missing, eldest first. */
    private const LINKS = ['me' => [], 'parent' => ['me'], 'grandparent' => ['parent', 'me'], 'great' => ['grandparent', 'parent', 'me']];

    public string $search = '';

    /** @var int[] ids of the names that were opened, from the first generation down */
    #[Locked]
    public array $path = [];

    #[Locked]
    public ?int $chosen = null;

    #[Locked]
    public bool $changing = false;

    public string $link = '';

    /** @var array<string, array{name: string, sex: string}> */
    public array $missing = [];

    public function boot(): void
    {
        abort_unless(config('family.choosing') && auth()->user()?->waits() && auth()->user()->hasVerifiedEmail(), 403);
    }

    public function mount(): void
    {
        $this->path = array_filter([app(Kinship::class)->founder() ?? app(Kinship::class)->root()]);
        $this->clean();
    }

    /** Shows the children of a name, or goes back up to it. */
    public function open(int $id): void
    {
        $this->slowDown();
        $at = array_search($id, $this->path, true);
        if ($at !== false) {
            $this->path = array_slice($this->path, 0, $at + 1);
        } elseif ($this->names()->whereKey($id)->whereHas('parents', fn (Builder $q) => $q->whereKey(end($this->path)))->exists()) {
            $this->path[] = $id;
        } else {
            $this->path = [$this->names()->findOrFail($id)->id];
        }
        $this->search = '';
    }

    public function choose(int $id): void
    {
        $this->slowDown();
        $this->clean();
        $this->chosen = $this->names()->findOrFail($id)->id;
    }

    public function back(): void
    {
        $this->clean();
    }

    public function change(): void
    {
        $this->changing = true;
        $this->clean();
    }

    public function keep(): void
    {
        $this->changing = false;
        $this->clean();
    }

    public function save(): void
    {
        $this->slowDown();
        $person = $this->names()->with('user', 'children')->findOrFail($this->chosen);
        $needed = self::LINKS[$this->link] ?? throw ValidationException::withMessages(['link' => __('Choose who this person is to you.')]);
        $rules = [];
        foreach ($needed as $who) {
            $rules["missing.$who.name"] = 'required|string|max:100';
            $rules["missing.$who.sex"] = 'required|in:m,f';
        }
        $rules && $this->validate($rules);

        if ($this->link === 'me' && $person->living_status === LivingStatus::Late) {
            throw ValidationException::withMessages(['link' => __('This name is recorded as someone who has died. Look for another one, or choose your father or mother.')]);
        }
        if ($this->link === 'me' && $person->user) {
            throw ValidationException::withMessages(['link' => __('This name already has an account. Look for another one, or choose your father or mother.')]);
        }
        $missing = array_map(fn (string $who) => ['name' => trim($this->missing[$who]['name']), 'sex' => $this->missing[$who]['sex']], $needed);
        // The same name among the children is nearly always the same person.
        $same = $missing ? $person->children->first(fn (Person $child) => ! $child->name_hidden && Text::fold($child->name) === Text::fold($missing[0]['name'])) : null;
        if ($same) {
            throw ValidationException::withMessages(["missing.$needed[0].name" => __(':name is already in the record as a child of :parent. Go back and choose that name.', ['name' => $same->displayName(), 'parent' => $person->displayName()])]);
        }

        // Only while nobody has decided.
        $claim = Claim::where('user_id', auth()->id())->where('status', 'waiting')->firstOrFail();
        $claim->update(['person_id' => $person->id, 'missing' => $missing ?: null]);
        $this->changing = false;
        $this->clean();
        $this->say(__('Thank you. A custodian will look at your choice. We will email you when they have decided.'));
    }

    private function clean(): void
    {
        $this->resetErrorBag();
        $this->reset('chosen', 'link', 'search');
        $this->missing = array_fill_keys(self::LINKS['great'], ['name' => '', 'sex' => '']);
        // The record keeps each name by itself, without the father's name.
        $this->missing['me']['name'] = strtok(trim(auth()->user()->claim->full_name), ' ') ?: '';
    }

    private function names(): Builder
    {
        return Person::where('people.name_hidden', false);
    }

    /** Enough to find a name, too little to copy the whole family. */
    private function slowDown(): void
    {
        $key = 'choose|'.auth()->id();
        if (RateLimiter::tooManyAttempts($key, 200)) {
            throw ValidationException::withMessages(['search' => __('Too many tries. Please wait an hour.')]);
        }
        RateLimiter::hit($key, 3600);
    }

    public function updatedSearch(): void
    {
        $this->slowDown();
    }

    public function render()
    {
        $claim = auth()->user()->claim()->with('person.parents.parents')->first();
        $asked = mb_strlen(trim($this->search)) > 1;
        $near = false;
        $list = fn (Builder $query) => $query->with('parents.parents')->withCount(['children' => fn (Builder $q) => $q->where('name_hidden', false)]);
        $found = collect();

        if ($this->chosen === null && $asked) {
            $found = $list($this->names()->search($this->search))->orderBy('name')->orderBy('record_no')->limit(20)->get();
            if ($near = $found->isEmpty()) {
                $found = $list($this->names()->search($this->search, true))->orderBy('name')->orderBy('record_no')->limit(20)->get();
            }
        } elseif ($this->chosen === null && $this->path) {
            $found = $list($this->names()->whereHas('parents', fn (Builder $q) => $q->whereKey(end($this->path))))->orderBy('position')->get();
        }

        $open = Person::whereIn('id', $this->path)->with('parents.parents')->get()->keyBy('id');

        return view('livewire.choose-name', [
            'claim' => $claim,
            'asked' => $asked,
            'near' => $near,
            'found' => $found,
            'open' => collect($this->path)->map(fn (int $id) => $open[$id] ?? null)->filter(),
            'person' => $this->chosen ? $this->names()->with('parents.parents')->find($this->chosen) : null,
            'needed' => self::LINKS[$this->link] ?? [],
        ]);
    }
}
