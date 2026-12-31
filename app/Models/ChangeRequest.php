<?php

namespace App\Models;

use App\Enums\LivingStatus;
use App\Support\Kinship;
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
        return isset($this->details['person_id']) ? Person::find($this->details['person_id']) : null;
    }

    /** One line that says what would change. */
    public function summary(): string
    {
        $name = $this->other()?->displayName() ?? $this->details['name'] ?? '';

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

    public function approve(User $by): void
    {
        DB::transaction(function () use ($by) {
            $fresh = self::whereKey($this->id)->lockForUpdate()->firstOrFail();
            if (! in_array($fresh->status, ['waiting', 'elder'], true)) {
                throw self::problem(__('Someone has already decided this one.'));
            }
            Change::because('Suggestion '.$this->id, fn () => $this->apply());
            $this->update(['status' => 'approved', 'decided_by_id' => $by->id]);
        });
        app(Kinship::class)->forget();
    }

    private function apply(): void
    {
        $person = $this->person;
        $details = $this->details ?? [];

        match ($this->kind) {
            'name' => $person->update(['name' => $details['name']]),
            'other_name' => $this->addName($person, $details['name']),
            'sex' => $person->update(['sex' => $details['sex']]),
            'late' => $person->update(['living_status' => LivingStatus::Late]),
            'child' => $this->link($this->otherOrNew(), $person, ['m' => 'father', 'f' => 'mother'][$person->sex] ?? null),
            'parent' => $this->link($person, $this->otherOrNew($details['role'] === 'mother' ? 'f' : 'm'), $details['role']),
            'spouse' => $this->marry($person, $this->otherOrNew()),
            'unlink' => $this->unlink($person, (int) $details['person_id']),
            default => null, // the custodian has dealt with it by hand
        };
    }

    private function addName(Person $person, string $name): void
    {
        $person->names()->firstOrCreate(['kind' => 'other_spelling', 'name' => $name]);
        $person->refreshSearchText();
    }

    private function otherOrNew(?string $sex = null): Person
    {
        if ($other = $this->other()) {
            return $other;
        }
        if (isset($this->details['person_id'])) {
            throw self::problem(__('That record no longer exists.'));
        }

        $person = Person::create([
            'record_no' => max(self::FIRST_NEW_RECORD - 1, (int) Person::max('record_no')) + 1,
            'name' => $this->details['name'],
            'sex' => $this->details['sex'] ?? $sex,
            'position' => (int) Person::max('position') + 1,
        ]);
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
