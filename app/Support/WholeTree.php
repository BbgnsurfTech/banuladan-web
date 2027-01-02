<?php

namespace App\Support;

use App\Models\NameSpelling;
use App\Models\Person;

/**
 * Someone and all their descendants, for the view that shows a family at a glance and makes a picture or a PDF of it.
 * That picture gets passed on. So a hidden name stays hidden for every reader, as in the family book, and no photographs of members are in it.
 */
class WholeTree
{
    public function __construct(private Kinship $kinship) {}

    /**
     * Everyone stands in it once, beside the parent who is nearest to the start. Parents always come before their children.
     *
     * With a line from the start down to someone, it holds only that line, the brothers and sisters of the last person, and all who descend from that person.
     *
     * @param  int[]  $line
     * @return list<array{int, int, string, string, int}> the record number, the place of the parent in this list (-1 for the first), the name,
     *                                                    the figure ("m", "f" or nothing), and how many children are recorded
     */
    public function of(int $start, array $line = []): array
    {
        $people = Person::whereIn('id', [$start, ...$this->kinship->descendants($start)])->toBase()
            ->get(['id', 'record_no', 'name', 'sex', 'name_hidden', 'position'])->keyBy('id');
        $families = $this->kinship->families();
        $ajami = app()->getLocale() === 'ha-Arab';
        $hidden = __('Name hidden');

        $rows = [];
        $seen = [$start => true];
        $next = [[$start, -1]];
        for ($at = 0; isset($next[$at]); $at++) {
            [$id, $parent] = $next[$at];
            $person = $people[$id];
            $children = array_values(array_filter(array_unique($families[$id] ?? []), fn (int $child) => isset($people[$child])));
            usort($children, fn (int $a, int $b) => [$people[$a]->position, $a] <=> [$people[$b]->position, $b]);
            $rows[] = [
                (int) $person->record_no, $parent,
                $person->name_hidden ? $hidden : ($ajami ? NameSpelling::ajami($person->name) : $person->name),
                $person->name_hidden ? '' : (string) $person->sex, count($children),
            ];
            $on = array_search($id, $line, true);
            $beside = $line && $parent >= 0 && $next[$parent][0] === ($line[count($line) - 2] ?? null) && $on === false;
            $shown = match (true) {
                $beside => [],
                $on !== false && $on < count($line) - 2 => [$line[$on + 1]],
                default => $children,
            };
            foreach ($shown as $child) {
                if (! isset($seen[$child])) {
                    $seen[$child] = true;
                    $next[] = [$child, $at];
                }
            }
        }

        return $rows;
    }
}
