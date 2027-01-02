<?php

namespace App\Support\Report;

use App\Enums\Audience;
use App\Enums\LivingStatus;
use App\Models\NameSpelling;
use App\Models\Person;
use App\Models\Profile;
use App\Support\History;
use App\Support\Kinship;
use Illuminate\Support\Str;
use Mpdf\Mpdf;

/**
 * One house of the family as a yearbook to print: the history, a summary, the tree, faces, every couple with its children, and a list of the names.
 * A printed page can reach anybody. So a hidden name stays hidden even when the reader may see it on the site, and a picture and a few words
 * are only in it when the member allowed that for the book.
 */
class Book
{
    /** @var array<int, string> the number of each descendant, for example 2.1.4 */
    private array $numbers = [];

    /** @var array<int, Person> */
    private array $people = [];

    public function __construct(private Kinship $kinship, private Person $head) {}

    /** Where the house divides: the head, or the first below who has more than one child. */
    private int $top;

    /** @var array<int, array{face: ?string, brief: ?string}> */
    private array $faces = [];

    public static function pdf(Person $head, bool $large): string
    {
        // A big house takes a while.
        @set_time_limit(300);
        @ini_set('memory_limit', '512M');
        $book = new self(app(Kinship::class), $head);
        $title = $head->id === app(Kinship::class)->root() ? __('The whole family') : __('The house of :name', ['name' => $book->name($head)]);
        $pdf = Pdf::paper($title);
        $data = $book->contents() + ['history' => History::pages(), 'title' => $title, 'rtl' => $pdf->directionality === 'rtl', 'size' => $large ? 14 : 10];
        $html = view('report.book', $data)->render();
        // In parts, because the library refuses a very long text at once.
        foreach (explode('<!-- part -->', $html) as $part) {
            $pdf->WriteHTML($part);
        }
        $book->contentsPage($pdf, $data);

        return $pdf->Output('', 'S');
    }

    /** The page numbers are only known at the end, so the list of contents is written last, on the page that was left for it. */
    private function contentsPage(Mpdf $pdf, array $data): void
    {
        $last = $pdf->page;
        $marks = array_values(array_filter($pdf->BMoutlines, fn (array $mark) => $mark['l'] < 2));
        $pdf->page = 2;
        $html = view('report.book-contents', ['marks' => array_slice($marks, 0, 34), 'rtl' => $data['rtl']])->render();
        $pdf->WriteFixedPosHTML($html, 24, 50, 162, 215, 'auto');
        $pdf->page = $last;
    }

    /** @return array<string, mixed> */
    public function contents(): array
    {
        $children = $this->kinship->families();
        $depth = $this->number($children);
        $couples = array_intersect_key($this->kinship->couples(), $this->numbers);
        $origins = $this->kinship->origins();
        $line = array_slice($this->kinship->line($this->head->id, $this->kinship->root()), 0, -1);
        $ids = array_unique([...array_keys($this->numbers), ...$line, ...array_merge(...array_values($couples) ?: [[]]), ...array_merge(...array_values(array_intersect_key($origins, $this->numbers)) ?: [[]])]);
        foreach (array_chunk($ids, 500) as $some) {
            $this->people += Person::whereKey($some)->get(['id', 'record_no', 'name', 'sex', 'living_status', 'name_hidden', 'possible_duplicate_of_id', 'unnamed_children_count'])->keyBy('id')->all();
        }
        $this->faces = $this->faces();
        $this->top = $this->head->id;
        while (count($children[$this->top] ?? []) === 1 && ($depth[$children[$this->top][0]] ?? 0) > $depth[$this->top]) {
            $this->top = $children[$this->top][0];
        }

        $families = [];
        foreach ($this->numbers as $id => $number) {
            if (empty($children[$id])) {
                continue;
            }
            $families[] = [
                'id' => $id, 'number' => $number, 'name' => $this->name($this->people[$id]), 'late' => $this->late($id), 'face' => $this->faces[$id]['face'] ?? null,
                'parent' => $id === $this->head->id ? null : $this->parentOf($id, $origins),
                'spouses' => $this->spouses($id, $couples),
                'children' => array_map(fn (int $child) => [
                    'number' => $this->numbers[$child], 'name' => $this->name($this->people[$child]), 'late' => $this->late($child), 'face' => $this->faces[$child]['face'] ?? null,
                    'other' => $this->other($child, $id, $origins),
                    // Someone with children has a part of their own. Whoever has none is only here, so their marriage is, too.
                    'more' => ! empty($children[$child]),
                    'spouses' => empty($children[$child]) ? $this->spouses($child, $couples) : [],
                ], $children[$id]),
            ];
        }
        $limbs = $this->limbs($children, $depth);

        return [
            'intro' => ['line' => array_map(fn (int $id) => $this->name($this->people[$id]), $line), 'names' => count($this->numbers), 'generations' => max($depth) + 1],
            'summary' => (new BookSummary($this->people, $this->numbers, $depth, $children, $origins, $couples, $this->name(...)))->all(),
            'top' => $this->top === $this->head->id ? null : $this->name($this->people[$this->top]),
            'limbs' => $limbs,
            'chapters' => $this->chapters($families, $limbs),
            'portraits' => $this->portraits($origins),
            'index' => $this->index(),
        ];
    }

    /** Pictures and words of members, unless they said no. The picture has to be one that all members may see. @return array<int, array{face: ?string, brief: ?string}> */
    private function faces(): array
    {
        return Profile::with('user')->where(fn ($q) => $q->whereNull('in_book')->orWhere('in_book', true))->get()
            ->filter(fn (Profile $profile) => $profile->user->approved_at && isset($this->people[$profile->user->person_id ?? 0]) && ! $this->people[$profile->user->person_id]->name_hidden)
            ->mapWithKeys(fn (Profile $profile) => [(int) $profile->user->person_id => [
                'face' => $profile->picture && $profile->audience('picture') === Audience::Members ? BookArt::face($profile->picture) : null, 'brief' => $profile->brief,
            ]])->filter(fn (array $one) => $one['face'] || $one['brief'])->all();
    }

    /** The children of the one where the house divides, each with everyone below. @return list<array<string, mixed>> */
    private function limbs(array $children, array $depth): array
    {
        $limbs = [];
        foreach ($children[$this->top] ?? [] as $child) {
            $limbs[$this->numbers[$child]] = ['number' => $this->numbers[$child], 'name' => $this->name($this->people[$child]), 'late' => $this->late($child), 'face' => $this->faces[$child]['face'] ?? null, 'levels' => [], 'children' => array_map(
                fn (int $one) => [$this->numbers[$one], $this->name($this->people[$one])], $children[$child] ?? [])];
        }
        foreach ($this->numbers as $id => $number) {
            // Whoever descends in two ways is one leaf, on the limb of their number.
            $limb = $this->limbOf($number);
            if (isset($limbs[$limb])) {
                $level = $depth[$id] - $depth[$this->top];
                $limbs[$limb]['levels'][$level] = ($limbs[$limb]['levels'][$level] ?? 0) + 1;
            }
        }
        foreach ($limbs as $n => $limb) {
            ksort($limbs[$n]['levels']);
            $limbs[$n]['count'] = array_sum($limb['levels']);
        }

        return array_values(array_filter($limbs, fn (array $limb) => $limb['count'] > 0));
    }

    /** The first part of a number, down to the children where the house divides. */
    private function limbOf(string $number): string
    {
        $top = $this->numbers[$this->top];

        return implode('.', array_slice(explode('.', $number), 0, $top === '' ? 1 : substr_count($top, '.') + 2));
    }

    /** First the head of the house, then a chapter for each child, in the order of the numbers. */
    private function chapters(array $families, array $limbs): array
    {
        usort($families, fn (array $a, array $b) => strnatcmp($a['number'], $b['number']));
        $limbs = array_column($limbs, null, 'number');
        $chapters = [];
        foreach ($families as $family) {
            $limb = $this->limbOf($family['number']);
            $chapters[isset($limbs[$limb]) ? $limb : '']['families'][] = $family;
        }
        foreach ($chapters as $limb => $chapter) {
            $chapters[$limb]['limb'] = $limbs[$limb] ?? null;
        }

        return array_values($chapters);
    }

    /** @return list<array<string, mixed>> */
    private function portraits(array $origins): array
    {
        return collect($this->faces)->intersectByKeys($this->numbers)->map(fn (array $one, int $id) => $one + [
            'number' => $this->numbers[$id], 'name' => $this->name($this->people[$id]), 'parent' => $id === $this->head->id ? null : $this->parentOf($id, $origins),
        ])->sort(fn (array $a, array $b) => strnatcmp($a['number'], $b['number']))->values()->all();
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

    /** @return list<array{string, string, string}> every name with its number and first letter, by name */
    private function index(): array
    {
        return collect($this->numbers)->forget($this->head->id)->reject(fn (string $number, int $id) => $this->people[$id]->name_hidden)
            ->map(fn (string $number, int $id) => [$this->name($this->people[$id]), $number, Str::ascii($this->people[$id]->name)])
            ->sort(fn (array $a, array $b) => strnatcasecmp($a[2], $b[2]) ?: strnatcmp($a[1], $b[1]))->map(fn (array $one) => [$one[0], $one[1], app()->getLocale() === 'ha-Arab' ? '' : mb_strtoupper(mb_substr(ltrim($one[2], '(\'"'), 0, 1))])->values()->all();
    }
}
