<?php

namespace App\Support;

use App\Enums\Confidence;
use App\Enums\LivingStatus;
use App\Models\Change;
use App\Models\Marriage;
use App\Models\ParentLink;
use App\Models\Person;
use App\Models\Source;
use Illuminate\Support\Facades\DB;

/**
 * Loads a family list. The whole file is checked before anything is written,
 * and people already in the record are left alone unless an update is asked for.
 */
class FamilyImport
{
    /** @var list<string> Problems that stop the import. */
    public array $errors = [];

    /** @var list<string> Rows whose person is already recorded with something different. */
    public array $differences = [];

    public int $added = 0;

    public int $updated = 0;

    public int $marriages = 0;

    /** @var array<int, array<string, string>> */
    private array $rows = [];

    /** @var array<int, Person> */
    private array $people = [];

    public function __construct(private string $path, private bool $update = false) {}

    public function check(): bool
    {
        $this->rows = $this->errors = [];

        foreach (FamilyCsv::read($this->path, ['record_id', 'name']) as $line => $row) {
            $id = $row['record_id'];

            if (! ctype_digit($id) || (int) $id < 1) {
                $this->errors[] = "Line {$line}: the record number \"{$id}\" is not a whole number.";
            } elseif (isset($this->rows[(int) $id])) {
                $this->errors[] = "Line {$line}: record {$id} appears twice.";
            } elseif ($row['name'] === '') {
                $this->errors[] = "Line {$line}: record {$id} has no name.";
            } elseif (! in_array(strtolower($row['sex'] ?? ''), ['', 'm', 'f'], true)) {
                $this->errors[] = "Line {$line}: the sex of record {$id} must be m, f or empty.";
            } else {
                $this->rows[(int) $id] = $row;
            }
        }

        $this->people = Person::with('parents')->get()->keyBy('record_no')->all();
        $this->checkLinks();

        if (! $this->errors) {
            $this->checkCircles();
        }

        foreach ($this->rows as $id => $row) {
            if (isset($this->people[$id]) && $changed = $this->differencesFor($this->people[$id], $row)) {
                $this->differences[] = "Record {$id}, {$row['name']}: ".implode(', ', $changed);
            }
        }

        $this->added = count(array_diff_key($this->rows, $this->people));

        return ! $this->errors;
    }

    public function run(): void
    {
        DB::transaction(fn () => Change::because('Import of '.basename($this->path), function () {
            $write = array_filter($this->rows, fn ($row, $id) => $this->update || ! isset($this->people[$id]), ARRAY_FILTER_USE_BOTH);
            $position = 0;

            foreach (array_keys($this->rows) as $id) {
                $position++;

                if (isset($write[$id])) {
                    $this->savePerson($id, $write[$id], $position);
                }
            }

            foreach ($write as $id => $row) {
                $this->saveLinks($this->people[$id], $row);
            }
        }));
    }

    private function savePerson(int $id, array $row, int $position): void
    {
        $person = $this->people[$id] ?? new Person(['record_no' => $id, 'position' => $position]);
        $known = $person->exists;
        $person->fill($this->values($row))->save();
        $this->updated += (int) ($known && $person->wasChanged());
        $this->people[$id] = $person;

        foreach (['as_written', 'other_spelling'] as $kind) {
            if (($row[$kind] ?? '') !== '') {
                $person->names()->firstOrCreate(['kind' => $kind, 'name' => $row[$kind]]);
            }
        }

        if ($person->names()->exists()) {
            $person->refreshSearchText();
        }

        $source = Source::firstOrCreate(['title' => ($row['source'] ?? '') ?: 'Import of '.basename($this->path)]);

        foreach (['record' => null, 'spouse' => $row['husband_as_written'] ?? '', 'children' => $row['children_as_written'] ?? ''] as $about => $quote) {
            if ($quote !== '') { // null is the plain record, which always gets a citation
                $person->citations()->firstOrCreate(['source_id' => $source->id, 'about' => $about], ['quote' => $quote]);
            }
        }
    }

    private function saveLinks(Person $person, array $row): void
    {
        $wanted = [];

        foreach ($this->numbers($row, 'parent_id', 'other_parent_id') as $no) {
            $wanted[$this->people[$no]->id] = $this->people[$no];
        }

        // Links that the file no longer names are only removed when an update is asked for.
        ParentLink::where('child_id', $person->id)->whereNotIn('parent_id', array_keys($wanted))->get()->each->delete();

        foreach ($wanted as $parent) {
            $role = ['m' => 'father', 'f' => 'mother'][$parent->sex] ?? null;
            ParentLink::firstOrCreate(
                ['child_id' => $person->id, 'parent_id' => $parent->id],
                ['role' => $role, 'confidence' => Confidence::Likely],
            );
        }

        $confirmed = $this->numbers($row, 'confirmed_spouse_ids');

        foreach ($this->numbers($row, 'linked_spouse_ids', 'confirmed_spouse_ids') as $no) {
            $marriage = Marriage::between($person, $this->people[$no], ['confidence' => Confidence::Likely]);
            $this->marriages += (int) $marriage->wasRecentlyCreated;

            if (in_array($no, $confirmed, true)) {
                $marriage->update(['confidence' => Confidence::Confirmed]);
            }
        }

        if ($twin = $this->numbers($row, 'possible_duplicate_of')[0] ?? null) {
            $person->update(['possible_duplicate_of_id' => $this->people[$twin]->id]);
        }
    }

    private function values(array $row): array
    {
        $late = in_array(strtolower($row['marked_late'] ?? ''), ['yes', 'y', '1', 'true'], true);
        $count = $row['unnamed_children_count'] ?? '';

        return [
            'name' => $row['name'],
            'sex' => strtolower($row['sex'] ?? '') ?: null,
            'living_status' => $late ? LivingStatus::Late : LivingStatus::Unknown,
            'unnamed_children_count' => ctype_digit($count) ? (int) $count : null,
        ];
    }

    /** @return list<int> */
    private function numbers(array $row, string ...$columns): array
    {
        $text = implode(' ', array_map(fn ($column) => $row[$column] ?? '', $columns));

        return array_values(array_unique(array_map('intval', preg_split('/[^0-9]+/', $text, -1, PREG_SPLIT_NO_EMPTY))));
    }

    private function checkLinks(): void
    {
        foreach ($this->rows as $id => $row) {
            foreach ($this->numbers($row, 'parent_id', 'other_parent_id', 'linked_spouse_ids', 'confirmed_spouse_ids', 'possible_duplicate_of') as $no) {
                if ($no === $id) {
                    $this->errors[] = "Record {$id} is linked to itself.";
                } elseif (! isset($this->rows[$no]) && ! isset($this->people[$no])) {
                    $this->errors[] = "Record {$id} is linked to record {$no}, which is not in the file or the database.";
                }
            }

            $sexes = array_filter(array_map(fn ($no) => $this->sexOf($no), $this->numbers($row, 'parent_id', 'other_parent_id')));

            if (count($sexes) > 1 && count(array_unique($sexes)) === 1) {
                $this->errors[] = "Record {$id} has two ".($sexes[array_key_first($sexes)] === 'm' ? 'fathers.' : 'mothers.');
            }
        }
    }

    /** Nobody may be their own ancestor, or every walk up the tree would never end. */
    private function checkCircles(): void
    {
        $parents = [];

        foreach ($this->people as $id => $person) {
            $parents[$id] = $person->parents->pluck('record_no')->all();
        }

        foreach ($this->rows as $id => $row) {
            if ($this->update || ! isset($this->people[$id])) {
                $parents[$id] = $this->numbers($row, 'parent_id', 'other_parent_id');
            }
        }

        // Take away everyone whose parents are all settled. Whoever is left is in or below a circle.
        do {
            $before = count($parents);
            $parents = array_filter($parents, fn ($list) => array_filter($list, fn ($no) => isset($parents[$no])));
        } while ($parents && count($parents) < $before);

        if ($parents) {
            $this->errors[] = 'These records are their own ancestors, or descend from someone who is: '.implode(', ', array_slice(array_keys($parents), 0, 20)).'.';
        }
    }

    private function sexOf(int $no): ?string
    {
        return isset($this->rows[$no]) ? (strtolower($this->rows[$no]['sex'] ?? '') ?: null) : ($this->people[$no]->sex ?? null);
    }

    /** @return list<string> */
    private function differencesFor(Person $person, array $row): array
    {
        $changed = array_keys((clone $person)->fill($this->values($row))->getDirty());
        $mine = $person->parents->pluck('record_no')->sort()->values()->all();
        $file = collect($this->numbers($row, 'parent_id', 'other_parent_id'))->sort()->values()->all();

        return $mine === $file ? $changed : [...$changed, 'parents'];
    }
}
