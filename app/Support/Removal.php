<?php

namespace App\Support;

use App\Models\Change;
use App\Models\ChangeRequest;
use App\Models\Citation;
use App\Models\Claim;
use App\Models\Custodian;
use App\Models\FundEntry;
use App\Models\Invitation;
use App\Models\Marriage;
use App\Models\ParentLink;
use App\Models\Person;
use App\Models\PersonName;
use App\Models\Recording;
use App\Models\TalkTurn;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Takes someone who was added by mistake out of the record, and puts them back.
 * All that hangs on the person goes into the change log under one reason, because the database deletes it together with them.
 */
class Removal
{
    private const REASON = 'Removed person';

    /** @return list<string> Why this person cannot be removed now. Empty when they can. */
    public static function hindrances(Person $person): array
    {
        $id = $person->id;
        $waiting = ChangeRequest::whereIn('status', ['waiting', 'elder'])->get()->contains(fn (ChangeRequest $request) => $request->person_id === $id
            || collect($request->added())->push($request->details ?? [])->contains(fn (array $one) => in_array($id, [(int) ($one['person_id'] ?? 0), (int) ($one['under']['id'] ?? 0), (int) ($one['other']['id'] ?? 0)], true)));

        return array_keys(array_filter([
            __('Children are recorded under this person. Remove those links first.') => ParentLink::where('parent_id', $id)->exists(),
            __('A marriage is recorded. Remove that link first.') => Marriage::where('first_person_id', $id)->orWhere('second_person_id', $id)->exists(),
            __('An account is joined to this name. Take the name off the account first.') => User::where('person_id', $id)->exists(),
            __('A custodian looks after the house of this person.') => Custodian::where('head_person_id', $id)->exists() || Invitation::where('head_person_id', $id)->where('expires_at', '>', now())->exists(),
            __('Someone who asks to join chose this name. Answer that first.') => Claim::where('person_id', $id)->where('status', 'waiting')->exists(),
            __('A voice recording belongs to this person. Delete it or change who speaks first.') => Recording::where('person_id', $id)->exists(),
            __('The support fund has a line about this person.') => FundEntry::where('person_id', $id)->exists(),
            __('A correction about this person is still waiting. Decide on it first.') => $waiting,
        ]));
    }

    public static function remove(Person $person): void
    {
        DB::transaction(function () use ($person) {
            $person = Person::whereKey($person->id)->lockForUpdate()->firstOrFail();

            if ($hindrances = self::hindrances($person)) {
                throw ValidationException::withMessages(['removal' => $hindrances]);
            }

            Change::because(self::REASON.' '.$person->id.' '.bin2hex(random_bytes(4)), function () use ($person) {
                ParentLink::where('child_id', $person->id)->get()->each->delete();
                $person->names()->get()->each->delete();
                $person->citations()->get()->each(fn (Citation $citation) => self::keep($citation));
                ChangeRequest::where('person_id', $person->id)->get()->each(fn (ChangeRequest $request) => self::keep($request));
                Person::where('possible_duplicate_of_id', $person->id)->get()->each->update(['possible_duplicate_of_id' => null]);
                $person->delete();
            });
        });
        app(Kinship::class)->forget();
    }

    /** @return Collection<int, object{id: int, name: string, record_no: int, at: Carbon, user_id: ?int}> Those who are out of the record now, last removed first. */
    public static function removed(): Collection
    {
        $gone = self::log()->where('action', 'deleted')->where('subject_type', (new Person)->getMorphClass())->latest('id')->get();
        $back = $gone->isEmpty() ? [] : Person::whereKey($gone->pluck('subject_id')->all())->pluck('id')->all();

        return $gone->whereNotIn('subject_id', $back)->unique('subject_id')->filter(fn (Change $change) => isset($change->before['name']))->values()
            ->map(fn (Change $change) => (object) ['id' => $change->id, 'name' => $change->before['name'], 'record_no' => (int) $change->before['record_no'], 'at' => $change->created_at, 'user_id' => $change->user_id]);
    }

    /** @param  int  $id  the row of the change log, as in removed() */
    public static function putBack(int $id): Person
    {
        abort_unless(self::removed()->contains('id', $id), 404);
        $reason = Change::findOrFail($id)->reason;

        $person = DB::transaction(function () use ($id, $reason) {
            $change = Change::findOrFail($id);

            if (Person::where('record_no', $change->before['record_no'])->exists()) {
                throw ValidationException::withMessages(['removal' => __('Record number :number is used by someone else now.', ['number' => $change->before['record_no']])]);
            }

            return Change::because('Put back: '.$reason, function () use ($change, $reason) {
                $values = $change->before;
                $twin = $values['possible_duplicate_of_id'] ?? null;
                $values['possible_duplicate_of_id'] = $twin && Person::whereKey($twin)->exists() ? $twin : null;
                $person = (new Person)->forceFill(['id' => $change->subject_id] + $values);
                $person->save();

                foreach (Change::where('reason', $reason)->whereKeyNot($change->id)->orderBy('id')->get() as $part) {
                    self::restore($part, $person);
                }
                $person->refreshSearchText();

                return $person;
            });
        });
        app(Kinship::class)->forget();

        return $person;
    }

    /**
     * Forgets a removed person for good: what the history still says about them goes, and only the record number stays, so that nobody else gets it.
     * The history cannot be edited in any other way. Safety copies made before still hold the name.
     */
    public static function erase(int $id): void
    {
        abort_unless(self::removed()->contains('id', $id), 404);

        DB::transaction(function () use ($id) {
            $gone = Change::findOrFail($id);
            $type = (new Person)->getMorphClass();
            $log = fn () => DB::table('change_log');
            // An old suggestion to add this person holds the name too.
            $names = Change::where('subject_type', $type)->where('subject_id', $gone->subject_id)->get()->flatMap(fn (Change $one) => [$one->before['name'] ?? null, $one->after['name'] ?? null])->filter()->all();
            $parents = Change::where('reason', $gone->reason)->where('subject_type', (new ParentLink)->getMorphClass())->get()->map(fn (Change $one) => $one->before['parent_id'] ?? null)->all();
            $clean = fn (array $one) => in_array($one['name'] ?? null, $names, true) ? array_replace($one, ['name' => '…']) : $one;
            foreach (ChangeRequest::where(fn ($q) => $q->whereIn('person_id', $parents)->orWhere('kind', 'list'))->whereNotNull('details')->get() as $request) {
                $details = $clean($request->details);
                if (isset($details['people'])) {
                    $details['people'] = array_map($clean, $details['people']);
                }
                $request->update(['details' => $details]);
            }
            $parts = [(new PersonName)->getMorphClass(), (new Citation)->getMorphClass(), (new ChangeRequest)->getMorphClass()];
            foreach (Change::whereIn('subject_type', $parts)->get() as $one) {
                if ((int) ($one->before['person_id'] ?? $one->after['person_id'] ?? 0) === $gone->subject_id) {
                    $log()->where('id', $one->id)->update(['before' => null, 'after' => null]);
                }
            }
            $log()->where('subject_type', $type)->where('subject_id', $gone->subject_id)->update(['before' => null, 'after' => null]);
            $log()->where('id', $id)->update(['before' => json_encode(['record_no' => $gone->before['record_no']])]);
            TalkTurn::whereJsonContains('named', $gone->subject_id)->delete();
            Change::create(['user_id' => auth()->id(), 'subject_type' => $type, 'subject_id' => $gone->subject_id, 'action' => 'erased', 'reason' => 'Erased for good', 'before' => null, 'after' => null]);
        });
    }

    /** The name of someone who is no longer in the record, for old suggestions that speak of them. */
    public static function nameOf(int $person): string
    {
        return self::written(self::log()->where('action', 'deleted')->where('subject_type', (new Person)->getMorphClass())->where('subject_id', $person)->latest('id')->first()?->before);
    }

    public static function nameOfNumber(int $record): string
    {
        return self::written(self::log()->where('action', 'deleted')->where('subject_type', (new Person)->getMorphClass())->latest('id')->get()->first(fn (Change $change) => (int) ($change->before['record_no'] ?? 0) === $record)?->before);
    }

    private static function written(?array $before): string
    {
        return match (true) {
            ! isset($before['name']) => '',
            (bool) ($before['name_hidden'] ?? false) => __('Name hidden'),
            default => $before['name'],
        };
    }

    /** The highest record number that a removed person had, so that it is never given to someone else. */
    public static function highestNumber(): int
    {
        return (int) self::log()->where('action', 'deleted')->where('subject_type', (new Person)->getMorphClass())->get()->max(fn (Change $change) => $change->before['record_no']);
    }

    private static function restore(Change $part, Person $person): void
    {
        $before = $part->before ?? [];

        match ($part->subject_type) {
            (new PersonName)->getMorphClass() => PersonName::create($before),
            (new ParentLink)->getMorphClass() => self::fits($before) ? ParentLink::create($before) : null,
            (new Person)->getMorphClass() => Person::whereKey($part->subject_id)->whereNull('possible_duplicate_of_id')->first()?->update(['possible_duplicate_of_id' => $person->id]),
            (new Citation)->getMorphClass(), (new ChangeRequest)->getMorphClass() => self::again($part, $before),
            default => null,
        };
    }

    /** False when the parent has gone since, or when the link would no longer be allowed. */
    private static function fits(array $link): bool
    {
        return Person::whereKey($link['parent_id'])->exists();
    }

    /** Puts a row back as it was, except for people and sources that no longer exist. */
    private static function again(Change $part, array $before): void
    {
        $table = (new $part->subject_type)->getTable();

        foreach (['user_id' => 'users', 'decided_by_id' => 'users'] as $column => $other) {
            if (isset($before[$column]) && ! DB::table($other)->where('id', $before[$column])->exists()) {
                $before[$column] = null;
            }
        }
        if (isset($before['source_id']) && ! DB::table('sources')->where('id', $before['source_id'])->exists()) {
            return;
        }
        DB::table($table)->insertOrIgnore($before);
    }

    /** These models do not write their own history. The whole row is kept, with its number. */
    private static function keep(Model $row): void
    {
        Change::create([
            'user_id' => auth()->id(), 'subject_type' => $row->getMorphClass(), 'subject_id' => $row->getKey(),
            'action' => 'deleted', 'reason' => Change::$reason, 'before' => $row->getRawOriginal(), 'after' => null,
        ]);
        $row->delete();
    }

    private static function log()
    {
        return Change::where('reason', 'like', self::REASON.' %');
    }
}
