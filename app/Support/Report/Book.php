<?php

namespace App\Support\Report;

use App\Enums\LivingStatus;
use App\Models\NameSpelling;
use App\Models\Person;
use App\Support\History;
use App\Support\Kinship;
use Illuminate\Support\Str;

/**
 * One house of the family as a book to print: every couple with its children, numbered from the head of the house down, and a list of the names.
 * A printed page can reach anybody, so it holds names only, and a hidden name stays hidden even when the reader may see it on the site.
 */
class Book
{
    /** @var array<int, string> the number of each descendant, for example 2.1.4 */
    private array $numbers = [];

    /** @var array<int, Person> */
    private array $people = [];

    public function __construct(private Kinship $kinship, private Person $head) {}

    public static function pdf(Person $head, bool $large): string
    {
        // A big house takes a while.
        @set_time_limit(300);
        $book = new self(app(Kinship::class), $head);
        $title = __('The house of :name', ['name' => $book->name($head)]);
        $pdf = Pdf::paper($title);
        $data = $book->contents() + ['history' => History::pages(), 'title' => $title, 'rtl' => $pdf->directionality === 'rtl', 'size' => $large ? 14 : 10];
        $html = view('report.book', $data)->render();
        // In parts, because the library refuses a very long text at once.
        foreach (explode('<!-- part -->', $html) as $part) {
            $pdf->WriteHTML($part);
        }

        return $pdf->Output('', 'S');
    }

    /** @return array{intro: array, families: list<array>, index: list<array{string, string}>} */
    public function contents(): array
    {
        $children = $this->kinship->families();
        $depth = $this->number($children);
        $couples = array_intersect_key($this->kinship->couples(), $this->numbers);
        $origins = $this->kinship->origins();
        $line = array_slice($this->kinship->line($this->head->id, $this->kinship->root()), 0, -1);
        $ids = array_unique([...array_keys($this->numbers), ...$line, ...array_merge(...array_values($couples) ?: [[]]), ...array_merge(...array_values(array_intersect_key($origins, $this->numbers)) ?: [[]])]);
        foreach (array_chunk($ids, 500) as $some) {
            $this->people += Person::whereKey($some)->get(['id', 'record_no', 'name', 'sex', 'living_status', 'name_hidden'])->keyBy('id')->all();
        }

        $families = [];
        foreach ($this->numbers as $id => $number) {
            if (empty($children[$id])) {
                continue;
            }
            $families[] = [
                'number' => $number, 'depth' => $depth[$id], 'name' => $this->name($this->people[$id]), 'late' => $this->late($id),
                'parent' => $id === $this->head->id ? null : $this->parentOf($id, $origins),
                'spouses' => $this->spouses($id, $couples),
                'children' => array_map(fn (int $child) => [
                    'number' => $this->numbers[$child], 'name' => $this->name($this->people[$child]), 'late' => $this->late($child),
                    'other' => $this->other($child, $id, $origins),
                    // Someone with children has a part of their own. Whoever has none is only here, so their marriage is, too.
                    'more' => ! empty($children[$child]),
                    'spouses' => empty($children[$child]) ? $this->spouses($child, $couples) : [],
                ], $children[$id]),
            ];
        }

        return [
            'intro' => ['line' => array_map(fn (int $id) => $this->name($this->people[$id]), $line), 'names' => count($this->numbers), 'generations' => max($depth) + 1],
            'families' => $families,
            'index' => $this->index(),
        ];
    }

    /** Numbers everyone once, generation by generation. Whoever descends in two ways keeps the shorter number. @return array<int, int> */
    private function number(array $children): array
    {
        $depth = $this->kinship->generations($this->head->id);
        $this->numbers = [$this->head->id => ''];
        foreach (array_keys($depth) as $id) {
            foreach ($children[$id] ?? [] as $at => $child) {
                $this->numbers[$child] ??= ltrim($this->numbers[$id].'.'.($at + 1), '.');
            }
        }

        return $depth;
    }

    private function name(Person $person): string
    {
        if ($person->name_hidden) {
            return __('Name hidden');
        }

        return app()->getLocale() === 'ha-Arab' ? NameSpelling::ajami($person->name) : $person->name;
    }

    private function late(int $id): bool
    {
        return $this->people[$id]->living_status === LivingStatus::Late && ! $this->people[$id]->name_hidden;
    }

    /** @return list<string> */
    private function spouses(int $id, array $couples): array
    {
        return array_map(fn (int $other) => $this->name($this->people[$other]).(($this->numbers[$other] ?? '') !== '' ? ' ('.$this->numbers[$other].')' : ''), array_unique($couples[$id] ?? []));
    }

    /** The parent inside this house, for the heading of a part. */
    private function parentOf(int $id, array $origins): ?string
    {
        $parent = collect($origins[$id] ?? [])->first(fn (int $one) => isset($this->numbers[$one]));

        return $parent ? __(['m' => 'Son of :name', 'f' => 'Daughter of :name'][$this->people[$id]->sex] ?? 'Child of :name', ['name' => $this->name($this->people[$parent])]) : null;
    }

    private function other(int $child, int $parent, array $origins): ?string
    {
        $other = collect($origins[$child] ?? [])->first(fn (int $one) => $one !== $parent);

        return $other ? __(['m' => 'Father: :name', 'f' => 'Mother: :name'][$this->people[$other]->sex] ?? 'Other parent: :name', ['name' => $this->name($this->people[$other])]) : null;
    }

    /** @return list<array{string, string}> every name with its number, by name */
    private function index(): array
    {
        return collect($this->numbers)->forget($this->head->id)->reject(fn (string $number, int $id) => $this->people[$id]->name_hidden)
            ->map(fn (string $number, int $id) => [$this->name($this->people[$id]), $number, Str::ascii($this->people[$id]->name)])
            ->sort(fn (array $a, array $b) => strnatcasecmp($a[2], $b[2]) ?: strnatcmp($a[1], $b[1]))->map(fn (array $one) => [$one[0], $one[1]])->values()->all();
    }
}
