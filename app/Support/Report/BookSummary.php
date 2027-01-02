<?php

namespace App\Support\Report;

use App\Enums\LivingStatus;
use App\Models\NameSpelling;
use App\Models\Person;
use App\Support\Analytics;
use App\Support\Text;
use Closure;

/** A house in numbers, for the family book, and what in the record deserves a second look. Nothing here is a verdict: each line only says where to ask. */
class BookSummary
{
    /** More children than this are possible, but worth asking about. */
    private const MANY = ['m' => 30, 'f' => 15];

    private const EXAMPLES = 8;

    /**
     * @param  array<int, Person>  $people
     * @param  array<int, string>  $numbers  everyone in the house
     * @param  array<int, int>  $depth
     * @param  array<int, int[]>  $children
     * @param  array<int, int[]>  $origins
     * @param  array<int, int[]>  $couples
     */
    public function __construct(private array $people, private array $numbers, private array $depth, private array $children, private array $origins, private array $couples, private Closure $name) {}

    /** @return array<string, mixed> */
    public function all(): array
    {
        $parents = array_intersect_key($this->children, $this->numbers);
        $sexes = $this->split(array_keys($this->numbers));
        $generations = [];
        foreach (array_keys($this->numbers) as $id) {
            $generations[$this->depth[$id]][] = $id;
        }
        ksort($generations);
        $sizes = array_count_values(array_map(fn (array $own) => min(12, count($own)), $parents));
        $late = count(array_filter(array_keys($this->numbers), fn (int $id) => $this->people[$id]->living_status === LivingStatus::Late));
        $couples = [];
        foreach (array_intersect_key($this->couples, $this->numbers) as $id => $others) {
            foreach ($others as $other) {
                $couples[min($id, $other).'-'.max($id, $other)] = true;
            }
        }

        return [
            'tiles' => array_values(array_filter([
                [__('Names'), count($this->numbers)], [__('Generations'), count($generations)],
                [__('Children'), count($generations[1] ?? [])], isset($generations[2]) ? [__('Grandchildren'), count($generations[2])] : null,
                [__('People with children in the record'), count($parents)], [__('Marriages in the record'), count($couples)],
                [__('Average number of children'), $parents ? number_format(array_sum(array_map(count(...), $parents)) / count($parents), 1) : '0'],
                [__('Recorded as late'), $late],
            ])),
            'sexes' => $sexes,
            'generations' => array_map(fn (array $ids) => $this->split($ids), $generations),
            'sizes' => $sizes ? array_map(fn (int $number) => $sizes[$number] ?? 0, range(1, max(array_keys($sizes)))) : [],
            'men' => $this->names('m'), 'women' => $this->names('f'),
            'checks' => $this->checks($parents, $generations),
        ];
    }

    /** @return array{int, int, int} men, women and not recorded */
    private function split(array $ids): array
    {
        $count = array_count_values(array_map(fn (int $id) => $this->people[$id]->sex ?? 'u', $ids));

        return [$count['m'] ?? 0, $count['f'] ?? 0, $count['u'] ?? 0];
    }

    /** @return list<array{string, int}> the first names that come back most often */
    private function names(string $sex): array
    {
        $names = [];
        foreach (array_keys($this->numbers) as $id) {
            $person = $this->people[$id];
            if ($person->sex === $sex && ! $person->name_hidden && ($word = Analytics::firstName($person->name))) {
                $names[Text::fold($word)][] = $word;
            }
        }
        $names = array_filter($names, fn (array $same) => count($same) > 1);
        uksort($names, fn ($a, $b) => count($names[$b]) <=> count($names[$a]) ?: strcmp((string) $a, (string) $b));

        return array_map(function (array $same) {
            $spellings = array_count_values($same);
            arsort($spellings);
            $name = (string) array_key_first($spellings);

            return [app()->getLocale() === 'ha-Arab' ? NameSpelling::ajami($name) : $name, count($same)];
        }, array_slice(array_values($names), 0, 6));
    }

    /** @return list<array{title: string, text: string, count: int, people: list<array{string, string}>}> */
    private function checks(array $parents, array $generations): array
    {
        $all = array_keys($this->numbers);
        $below = array_values(array_filter($all, fn (int $id) => $this->numbers[$id] !== ''));
        $has = fn (int $id, string $sex) => array_filter($this->origins[$id] ?? [], fn (int $parent) => $this->people[$parent]->sex === $sex) !== [];
        $unsure = fn (int $id) => array_filter($this->origins[$id] ?? [], fn (int $parent) => $this->people[$parent]->sex === null) !== [];
        $twice = $oneSided = $large = [];
        foreach ($parents as $id => $own) {
            $seen = [];
            foreach ($own as $child) {
                if (isset($this->numbers[$child]) && ! $this->people[$child]->name_hidden) {
                    $seen[Text::fold($this->people[$child]->name)][] = $child;
                }
            }
            foreach ($seen as $same) {
                if (count($same) > 1) {
                    array_push($twice, ...$same);
                }
            }
            [$men, $women, $none] = $this->split(array_values(array_filter($own, fn (int $child) => isset($this->people[$child]))));
            if ($none === 0 && $men + $women >= 6 && (! $men || ! $women)) {
                $oneSided[] = $id;
            }
            if (count($own) > (self::MANY[$this->people[$id]->sex] ?? self::MANY['f'])) {
                $large[] = $id;
            }
        }
        $old = count($generations) - 3; // the children of the last two generations may simply not be born yet

        return array_values(array_filter([
            $this->check(__('The same name twice among the children of one person'), __('They can be two people, or one person who was written down twice.'), array_values(array_unique($twice))),
            $this->check(__('May be someone who is in the record twice'), __('The record itself marks these names for a second look.'), array_filter($all, fn (int $id) => $this->people[$id]->possible_duplicate_of_id !== null)),
            $this->check(__('Six or more children, and all of them sons or all daughters'), __('It can be true. Often the others were only forgotten.'), $oneSided),
            $this->check(__('Very many children for one person'), __('The children of two people with the same name may have come together here.'), $large),
            $this->check(__('More children were counted than named'), __('The record says how many children there were, and some names are missing.'), array_filter($all, fn (int $id) => (int) $this->people[$id]->unnamed_children_count > 0)),
            $this->check(__('The father is not recorded'), __('Only the mother is known. Someone in her house may know his name.'), array_filter($below, fn (int $id) => ! $has($id, 'm') && ! $unsure($id))),
            $this->check(__('The mother is not recorded'), __('With her name, brothers and sisters of one mother can be told apart.'), array_filter($below, fn (int $id) => ! $has($id, 'f') && ! $unsure($id))),
            $this->check(__('Not recorded whether a man or a woman'), __('Then the site cannot say how others are related to this person.'), array_filter($all, fn (int $id) => $this->people[$id]->sex === null)),
            $this->check(__('In the older generations, without any children in the record'), __('Perhaps there were none. Perhaps nobody has told us yet.'), array_filter($below, fn (int $id) => $this->depth[$id] < $old && empty($this->children[$id]))),
        ]));
    }

    private function check(string $title, string $text, array $ids): ?array
    {
        if (! $ids) {
            return null;
        }
        $shown = array_filter($ids, fn (int $id) => ! $this->people[$id]->name_hidden);
        usort($shown, fn (int $a, int $b) => strnatcmp($this->numbers[$a], $this->numbers[$b]));

        return ['title' => $title, 'text' => $text, 'count' => count($ids), 'people' => array_map(fn (int $id) => [($this->name)($this->people[$id]), $this->numbers[$id]], array_slice($shown, 0, self::EXAMPLES))];
    }
}
