<?php

namespace App\Support;

use App\Models\Change;
use App\Models\Marriage;
use App\Models\Person;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Marks many people as men or women from a list with record_no, name and sex. It only fills in what is still empty.
 * With "m" or "f" in the column sex_was it also corrects someone who is marked that way, unless somebody changed the mark by hand.
 * Every list can be taken back.
 */
class SexList
{
    private const REASON = 'List of men and women';

    /** @var list<string> Problems in the file itself. */
    public array $errors = [];

    /** @var array<int, array{person: Person, sex: string}> People who will be marked for the first time. */
    public array $fill = [];

    /** @var array<int, array{person: Person, sex: string}> People whose mark will be corrected. */
    public array $correct = [];

    /** @var list<array{no: int, name: string, why: string}> People who stay as they are, with the reason. */
    public array $left = [];

    /** People who are already marked the way the list says. */
    public int $same = 0;

    public function __construct(private string $path) {}

    public function check(): bool
    {
        $this->errors = $this->fill = $this->correct = $this->left = [];
        $this->same = 0;
        $rows = [];

        foreach (FamilyCsv::read($this->path, ['record_no', 'name', 'sex']) as $line => $row) {
            $no = $row['record_no'];

            if (! ctype_digit($no) || isset($rows[(int) $no])) {
                $this->errors[] = __('Line :line, the record number is missing, wrong or there twice.', ['line' => $line]);
            } elseif (! in_array($row['sex'], ['m', 'f'], true) || ! in_array($row['sex_was'] ?? '', ['', 'm', 'f'], true)) {
                $this->errors[] = __('Line :line, write "m" for a man and "f" for a woman.', ['line' => $line]);
            } else {
                $rows[(int) $no] = $row;
            }
        }

        if ($this->errors) {
            return false;
        }

        $people = Person::with('children.parents')->get()->keyBy('record_no');
        $partners = $this->partners();
        $byHand = $this->changedByHand();
        $sexes = $people->pluck('sex', 'id')->all();

        foreach ($rows as $no => $row) {
            $person = $people[$no] ?? null;
            $why = match (true) {
                ! $person => __('Not in the record.'),
                Text::fold($person->name) !== Text::fold($row['name']) => __('The name in the record is different.'),
                $person->sex === $row['sex'] => '',
                $person->sex && $person->sex !== ($row['sex_was'] ?? '') => __('The record says otherwise.'),
                $person->sex && isset($byHand[$person->id]) => __('Someone changed this by hand.'),
                $this->clashes($person, $row['sex'], $sexes, $partners[$person->id] ?? []) => __('It does not fit with the husband, wife or other parent in the record.'),
                default => null,
            };

            if ($why === '') {
                $this->same++;
            } elseif ($why) {
                $this->left[] = ['no' => $no, 'name' => $row['name'], 'why' => $why];
            } else {
                $this->{$person->sex ? 'correct' : 'fill'}[$no] = ['person' => $person, 'sex' => $row['sex']];
                $sexes[$person->id] = $row['sex'];
            }
        }

        return true;
    }

    public function run(): int
    {
        $write = $this->fill + $this->correct;
        $reason = self::REASON.' '.now()->format('Y-m-d H:i:s').' '.bin2hex(random_bytes(3));
        DB::transaction(fn () => Change::because($reason, fn () => array_walk($write, fn ($one) => $one['person']->update(['sex' => $one['sex']]))));

        return count($write);
    }

    /** @return Collection<string, array{key: string, at: Carbon, user_id: ?int, people: int, back: int}> The lists used so far, newest first. */
    public static function used(int $most = 5): Collection
    {
        return Change::where('subject_type', (new Person)->getMorphClass())->where('reason', 'like', self::REASON.' %')
            ->selectRaw('reason, max(id) as last')->groupBy('reason')->orderByDesc('last')->limit($most)->pluck('reason')
            ->mapWithKeys(function (string $key) {
                $changes = self::changes($key);

                return [$key => ['key' => $key, 'at' => $changes[0]->created_at, 'user_id' => $changes[0]->user_id, 'people' => $changes->count(), 'back' => count(self::untouched($changes))]];
            });
    }

    /** Gives everyone from that list their old mark again, except those who were changed after it. */
    public static function takeBack(string $key): int
    {
        if (! str_starts_with($key, self::REASON.' ') || ($changes = self::changes($key))->isEmpty()) {
            throw new InvalidArgumentException('There is no such list.');
        }

        return DB::transaction(fn () => Change::because('Taken back: '.$key, function () use ($changes) {
            $old = $changes->pluck('before', 'subject_id');
            $people = self::untouched($changes);
            array_walk($people, fn (Person $person) => $person->update(['sex' => $old[$person->id]['sex'] ?? null]));

            return count($people);
        }));
    }

    /** @return Collection<int, Change> */
    private static function changes(string $key): Collection
    {
        return Change::where('subject_type', (new Person)->getMorphClass())->where('reason', $key)->orderBy('id')->get();
    }

    /** @return list<Person> The people of a list whose mark nobody changed since. */
    private static function untouched(Collection $changes): array
    {
        $last = self::marks()->where('id', '>=', $changes->min('id'))->get(['id', 'subject_id', 'after'])
            ->filter(fn (Change $change) => array_key_exists('sex', $change->after ?? []))->pluck('id', 'subject_id');
        $mine = $changes->filter(fn (Change $change) => $last[$change->subject_id] === $change->id);

        return $mine->pluck('subject_id')->chunk(500)->flatMap(fn ($ids) => Person::whereKey($ids->all())->get())->values()->all();
    }

    /** @return array<int, int> The people whose mark was changed in another way than through a list. */
    private function changedByHand(): array
    {
        return self::marks()->get(['id', 'subject_id', 'after', 'reason'])
            ->filter(fn (Change $change) => array_key_exists('sex', $change->after ?? []) && ! str_contains((string) $change->reason, self::REASON))
            ->pluck('id', 'subject_id')->all();
    }

    private static function marks()
    {
        return Change::where('subject_type', (new Person)->getMorphClass())->where('action', 'updated')->where('after', 'like', '%"sex"%')->orderBy('id');
    }

    /** @return array<int, list<int>> */
    private function partners(): array
    {
        $partners = [];

        foreach (Marriage::get(['first_person_id', 'second_person_id']) as $marriage) {
            $partners[$marriage->first_person_id][] = $marriage->second_person_id;
            $partners[$marriage->second_person_id][] = $marriage->first_person_id;
        }

        return $partners;
    }

    /** True when a wife or husband, or the other parent of a child, is marked the same. */
    private function clashes(Person $person, string $sex, array $sexes, array $partners): bool
    {
        $others = $person->children->flatMap(fn (Person $child) => $child->parents->pluck('id'))->merge($partners)->reject($person->id);

        return $others->contains(fn (int $id) => ($sexes[$id] ?? null) === $sex);
    }
}
