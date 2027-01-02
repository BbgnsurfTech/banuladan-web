<?php

namespace App\Models;

use App\Enums\LivingStatus;
use App\Support\Kinship;
use App\Support\Removal;
use App\Support\Text;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** A correction that a member suggests. The family record only changes when a custodian approves it. */
class ChangeRequest extends Model
{
    public const KINDS = ['name', 'other_name', 'sex', 'late', 'child', 'parent', 'spouse', 'unlink', 'other'];

    /** People added on the platform are numbered from here, so a later family list never uses the same number. */
    public const FIRST_NEW_RECORD = 100001;

    protected $guarded = [];

    /** The new record, once a correction that adds someone is approved. */
    public ?Person $made = null;

    protected function casts(): array
    {
        return ['details' => 'array'];
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Suggestions this person can decide on now. Those passed on wait for an elder. */
    public function scopeToDecide(Builder $query, User $user): void
    {
        if ($user->overseesAll()) {
            $query->whereIn('status', ['waiting', 'elder']);
        } else {
            $query->where('status', 'waiting')->whereIn('person_id', $user->house());
        }
    }

    public function other(): ?Person
    {
        return self::known($this->details ?? []);
    }

    private static function known(array $one): ?Person
    {
        return isset($one['person_id']) ? Person::find($one['person_id']) : null;
    }

    /**
     * Everyone this suggestion adds. Several children are kept in details as "people", one stands in details itself.
     * A whole family list ("list") also says who each one belongs to, as App\Support\NameList::suggestion() writes it.
     *
     * @return array<int, array{name?: string, sex?: string, person_id?: int}>
     */
    public function added(): array
    {
        return in_array($this->kind, ['child', 'parent', 'spouse', 'list'], true) ? $this->details['people'] ?? [$this->details ?? []] : [];
    }

    public static function nameOf(array $one): string
    {
        return self::known($one)?->displayName() ?? $one['name'] ?? (isset($one['person_id']) ? Removal::nameOf((int) $one['person_id']) : '');
    }

    private static function list(array $people): string
    {
        return implode(app()->getLocale() === 'ha-Arab' ? '، ' : ', ', array_map(self::nameOf(...), $people));
    }

    /** The names that the custodian did not take over from an approved suggestion. */
    public function leftOut(): string
    {
        return self::list(array_intersect_key($this->added(), array_flip($this->details['left'] ?? [])));
    }

    /** Names of children in the record that are written much like this new one, so that nobody is added twice. */
    public function alike(array $one): string
    {
        $parent = $this->kind === 'list' ? $this->belongsWith($one) : $this->person;
        if (! in_array($this->kind, ['child', 'list'], true) || isset($one['person_id']) || ! $parent instanceof Person || ($one['as'] ?? '') === 'spouse') {
            return '';
        }
        $words = fn (string $name) => array_values(array_filter(explode(' ', Text::fold($name))));
        $own = $words($one['name'] ?? '');

        return $parent->children->filter(function (Person $child) use ($own, $words) {
            $theirs = $words($child->name);

            return collect($own)->contains(fn (string $word) => array_intersect(Text::near($word, $theirs), $theirs) !== []);
        })->map->displayName()->implode(app()->getLocale() === 'ha-Arab' ? '، ' : ', ');
    }

    /** Whom someone on a family list belongs to: a person in the record, the name of another new person on it, or nobody any more. */
    private function belongsWith(array $one, string $as = 'under'): Person|string|null
    {
        return match (true) {
            isset($one[$as]['id']) => Person::find($one[$as]['id']),
            isset($one[$as]['at']) => $this->added()[$one[$as]['at']]['name'] ?? null,
            default => $as === 'under' ? $this->person : null,
        };
    }

    /** "Son of Bala. The other parent is Asabe", for a line on a family list. */
    public function place(array $one): string
    {
        [$under, $other] = array_map(function (string $as) use ($one) {
            $with = $this->belongsWith($one, $as);

            return $with instanceof Person ? $with->displayName() : $with;
        }, ['under', 'other']);
        $sex = $one['sex'] ?? self::known($one)?->sex;

        return implode('. ', array_filter([
            ($one['as'] ?? '') === 'spouse' ? __('Married to :name', ['name' => $under]) : __(['m' => 'Son of :name', 'f' => 'Daughter of :name'][$sex] ?? 'Child of :name', ['name' => $under]),
            $other ? __('The other parent is :name', ['name' => $other]) : null,
        ]));
    }

    /** One line that says what would change. */
    public function summary(): string
    {
        if (isset($this->details['people'])) {
            $names = self::list(array_diff_key($this->added(), array_flip($this->details['left'] ?? [])));

            if ($this->kind === 'list') {
                return __('Add from a family list: :names', ['names' => $names]);
            }

            return $this->kind === 'child' ? __('Add children: :names', ['names' => $names]) : __('Add husbands or wives: :names', ['names' => $names]);
        }
        $name = self::nameOf($this->details ?? []);

        return match ($this->kind) {
            'name' => __('Change the name to :name', ['name' => $name]),
            'other_name' => __('Add another name: :name', ['name' => $name]),
            'sex' => ($this->details['sex'] ?? '') === 'f' ? __('Record as female') : __('Record as male'),
            'late' => __('Record as late'),
            'child' => __('Add a child: :name', ['name' => $name]),
            'parent' => ($this->details['role'] ?? '') === 'mother' ? __('Add the mother: :name', ['name' => $name]) : __('Add the father: :name', ['name' => $name]),
            'spouse' => __('Add a husband or wife: :name', ['name' => $name]),
            'unlink' => __('Remove the link to :name', ['name' => $name]),
            default => __('Something else, explained in the note'),
        };
    }

    /** @param  int[]  $left  places in added() of the names that are not taken over */
    public function approve(User $by, array $left = []): void
    {
        $left = array_values(array_intersect(array_keys($this->added()), $left));
        if ($this->kind === 'list') {
            // Without the parent there is no place for the children either. A list has parents before children.
            foreach ($this->added() as $at => $one) {
                if (! in_array($at, $left, true) && in_array($one['under']['at'] ?? -1, $left, true)) {
                    $left[] = $at;
                }
            }
        }
        if ($left && count($left) === count($this->added())) {
            throw self::problem(__('Choose at least one name, or press "Do not change it".'));
        }
        DB::transaction(function () use ($by, $left) {
            $fresh = self::whereKey($this->id)->lockForUpdate()->firstOrFail();
            if (! in_array($fresh->status, ['waiting', 'elder'], true)) {
                throw self::problem(__('Someone has already decided this one.'));
            }
            Change::because('Suggestion '.$this->id, fn () => $this->apply($left));
            $this->update(['status' => 'approved', 'decided_by_id' => $by->id] + ($left ? ['details' => ['left' => $left] + $this->details] : []));
        });
        app(Kinship::class)->forget();
    }

    private function apply(array $left): void
    {
        $person = $this->person;
        $details = $this->details ?? [];
        if (isset($details['people'])) {
            $made = [];
            foreach (array_diff_key($this->added(), array_flip($left)) as $at => $one) {
                try {
                    $this->kind === 'list' ? $made[$at] = $this->addFromList($one, $made) : $this->add($person, $one);
                } catch (ValidationException $problem) {
                    // Which of the names it is about.
                    throw self::problem(self::nameOf($one).': '.$problem->getMessage());
                }
            }

            return;
        }

        match ($this->kind) {
            'name' => $person->update(['name' => $details['name']]),
            'other_name' => $this->addName($person, $details['name']),
            'sex' => $person->update(['sex' => $details['sex']]),
            'late' => $person->update(['living_status' => LivingStatus::Late]),
            'child', 'spouse' => $this->add($person, $details),
            'parent' => $this->link($person, $this->otherOrNew($details, $details['role'] === 'mother' ? 'f' : 'm'), $details['role']),
            'unlink' => $this->unlink($person, (int) $details['person_id']),
            default => null, // the custodian has dealt with it by hand
        };
    }

    /**
     * Records one father for several children of the same mother at once. A custodian decides it, so nobody has to approve it.
     *
     * @param  array{name?: string, person_id?: int}  $father
     * @param  iterable<Person>  $children
     */
    public static function recordFather(array $father, iterable $children, Person $mother, bool $married): Person
    {
        $him = DB::transaction(fn () => Change::because('Father of the children of record '.$mother->record_no, function () use ($father, $children, $mother, $married) {
            $change = new self;
            $him = $change->otherOrNew($father, 'm');
            if ($him->sex === 'f') {
                throw self::problem(__('This person is recorded as a woman.'));
            }
            foreach ($children as $child) {
                $change->link($child, $him, 'father');
            }
            if ($married) {
                $change->marry($him, $mother);
            }

            return $him;
        }));
        app(Kinship::class)->forget();

        return $him;
    }

    private function add(Person $person, array $one): void
    {
        $this->kind === 'child'
            ? $this->link($this->otherOrNew($one), $person, ['m' => 'father', 'f' => 'mother'][$person->sex] ?? null)
            : $this->marry($person, $this->otherOrNew($one));
    }

    /** @param  array<int, Person>  $made  those before this one on the list, by their place on it */
    private function addFromList(array $one, array $made): Person
    {
        $who = fn (string $as) => isset($one[$as]['id']) ? Person::find($one[$as]['id']) ?? throw self::problem(__('That record no longer exists.')) : $made[$one[$as]['at'] ?? -1] ?? null;
        $under = $who('under') ?? $this->person;
        $new = $this->otherOrNew($one);
        // Someone from the record can now stand below people that were added a moment ago.
        isset($one['person_id']) && app(Kinship::class)->forget();
        if (($one['as'] ?? '') === 'spouse') {
            $this->marry($under, $new);

            return $new;
        }
        foreach (array_filter([$under, $who('other')]) as $parent) {
            if (isset($one['person_id']) && ParentLink::where('child_id', $new->id)->where('parent_id', $parent->id)->exists()) {
                continue;
            }
            $this->link($new, $parent, ['m' => 'father', 'f' => 'mother'][$parent->sex] ?? null);
        }

        return $new;
    }

    private function addName(Person $person, string $name): void
    {
        $person->names()->firstOrCreate(['kind' => 'other_spelling', 'name' => $name]);
        $person->refreshSearchText();
    }

    private function otherOrNew(array $one, ?string $sex = null): Person
    {
        if ($other = self::known($one)) {
            return $other;
        }
        if (isset($one['person_id'])) {
            throw self::problem(__('That record no longer exists.'));
        }

        $person = Person::create([
            'record_no' => max(self::FIRST_NEW_RECORD - 1, (int) Person::max('record_no'), Removal::highestNumber()) + 1,
            'name' => $one['name'],
            'sex' => $one['sex'] ?? $sex,
            'position' => (int) Person::max('position') + 1,
        ] + (($one['late'] ?? false) ? ['living_status' => LivingStatus::Late] : []));
        $source = Source::firstOrCreate(['title' => 'Members of the family'], ['kind' => 'member']);
        $person->citations()->create(['source_id' => $source->id, 'about' => 'record']);

        return $this->made = $person;
    }

    private function link(Person $child, Person $parent, ?string $role): void
    {
        if ($child->is($parent) || in_array($child->id, app(Kinship::class)->ancestors($parent->id), true)) {
            throw self::problem(__('This would make someone their own ancestor.'));
        }
        if (ParentLink::where('child_id', $child->id)->where('parent_id', $parent->id)->exists()) {
            throw self::problem(__('This link is already in the record.'));
        }
        if ($role && ParentLink::where('child_id', $child->id)->where('role', $role)->exists()) {
            throw self::problem($role === 'mother' ? __('A mother is already recorded. Remove that link first if it is wrong.') : __('A father is already recorded. Remove that link first if it is wrong.'));
        }
        if (ParentLink::where('child_id', $child->id)->count() >= 2) {
            throw self::problem(__('Two parents are already recorded.'));
        }

        ParentLink::create(['child_id' => $child->id, 'parent_id' => $parent->id, 'role' => $role, 'confidence' => 'confirmed']);
    }

    private function marry(Person $a, Person $b): void
    {
        if ($a->is($b)) {
            throw self::problem(__('These are the same record.'));
        }
        // A couple that the documents only suggested becomes a confirmed one.
        Marriage::between($a, $b, ['confidence' => 'confirmed'])->update(['confidence' => 'confirmed']);
    }

    private function unlink(Person $person, int $other): void
    {
        $links = ParentLink::where(fn ($q) => $q->where('child_id', $person->id)->where('parent_id', $other))
            ->orWhere(fn ($q) => $q->where('child_id', $other)->where('parent_id', $person->id))->get();
        $marriages = Marriage::where('first_person_id', min($person->id, $other))->where('second_person_id', max($person->id, $other))->get();

        if ($links->isEmpty() && $marriages->isEmpty()) {
            throw self::problem(__('There is no such link in the record any more.'));
        }
        // One by one, so that each is written to the history.
        $links->concat($marriages)->each->delete();
    }

    private static function problem(string $message): ValidationException
    {
        return ValidationException::withMessages(['request' => $message]);
    }
}
