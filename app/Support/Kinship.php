<?php

namespace App\Support;

use App\Enums\Confidence;
use App\Models\Marriage;
use App\Models\ParentLink;
use App\Models\Person;

/**
 * Works out how people are related from the parent and marriage links. Nothing here is typed in or stored.
 * One copy serves a whole request (see AppServiceProvider), and forget() starts it again after a change.
 */
class Kinship
{
    /** @var array<int, int[]> */
    private array $parents = [];

    /** @var array<int, int[]> */
    private array $children = [];

    /** @var array<int, int[]> */
    private array $spouses = [];

    /** @var array<int, ?string> */
    private array $sex = [];

    /** @var array<int, array<int, ?string>> "father" or "mother" for each parent, where the link itself says so */
    private array $roles = [];

    /** @var array<int, ?array{by: string, who: int}> what through() worked out */
    private array $through = [];

    /** @var array<int, true>|null everyone who descends from the forefather, with the forefather */
    private ?array $family = null;

    private ?int $head = null;

    private bool $loaded = false;

    public function forget(): void
    {
        $this->loaded = false;
    }

    private function load(): void
    {
        if ($this->loaded) {
            return;
        }

        $this->parents = $this->children = $this->spouses = $this->roles = $this->through = [];
        $this->family = null;
        $this->sex = Person::orderBy('position')->orderBy('id')->pluck('sex', 'id')->all();

        foreach (ParentLink::where('confidence', '!=', Confidence::Disputed)->orderBy('id')->toBase()->get(['child_id', 'parent_id', 'role']) as $link) {
            $this->roles[$link->child_id][$link->parent_id] = $link->role;
            $this->parents[$link->child_id][] = (int) $link->parent_id;
            $this->children[$link->parent_id][] = (int) $link->child_id;
        }
        foreach (Marriage::where('confidence', '!=', Confidence::Disputed)->toBase()->get(['first_person_id', 'second_person_id']) as $couple) {
            $this->spouses[$couple->first_person_id][] = (int) $couple->second_person_id;
            $this->spouses[$couple->second_person_id][] = (int) $couple->first_person_id;
        }
        $this->loaded = true;
    }

    public function married(int $a, int $b): bool
    {
        $this->load();

        return in_array($b, $this->spouses[$a] ?? [], true);
    }

    /** @return int[] the person's ancestors, without the person */
    public function ancestors(int $id): array
    {
        $this->load();

        return $this->walk($id, $this->parents);
    }

    /** @return int[] the person's descendants, without the person */
    public function descendants(int $id): array
    {
        $this->load();

        return $this->walk($id, $this->children);
    }

    /** @return array<int, int> how many generations below this person each descendant stands, by the shortest line. The person is 0. */
    public function generations(int $id): array
    {
        $this->load();
        $depth = [$id => 0];
        for ($level = [$id], $at = 1; $level; $at++) {
            $next = [];
            foreach ($level as $parent) {
                foreach ($this->children[$parent] ?? [] as $child) {
                    if (! isset($depth[$child])) {
                        $depth[$child] = $at;
                        $next[] = $child;
                    }
                }
            }
            $level = $next;
        }

        return $depth;
    }

    /** @return array<int, int[]> the children of each person who has any */
    public function families(): array
    {
        $this->load();

        return $this->children;
    }

    /** @return array<int, int[]> the husband or wives of each person who has any */
    public function couples(): array
    {
        $this->load();

        return $this->spouses;
    }

    /** @return array<int, int[]> the parents of each person who has any */
    public function origins(): array
    {
        $this->load();

        return $this->parents;
    }

    private function walk(int $id, array $links): array
    {
        $seen = [];
        $next = $links[$id] ?? [];

        while ($next) {
            $one = array_shift($next);
            if ($one !== $id && ! isset($seen[$one])) {
                $seen[$one] = true;
                array_push($next, ...($links[$one] ?? []));
            }
        }

        return array_keys($seen);
    }

    /** The forefather with the most descendants. The whole tree starts there, whoever is looking. */
    public function root(): ?int
    {
        $this->load();
        $best = null;
        $most = -1;

        foreach (array_keys($this->children) as $id) {
            if (empty($this->parents[$id]) && ($count = count($this->descendants($id))) > $most) {
                [$best, $most] = [$id, $count];
            }
        }

        return $best ?? array_key_first($this->sex);
    }

    /** The first forefather with more than one child, where the family divides into branches. */
    public function founder(): ?int
    {
        $id = $this->root();
        $seen = [];
        while ($id && count($this->children[$id] ?? []) === 1 && ! isset($seen[$id])) {
            $seen[$id] = true;
            $id = $this->children[$id][0];
        }

        return isset($this->children[$id]) ? $id : null;
    }

    /**
     * Whether someone belongs to the family through the father or through the mother. The children pass it on:
     * whoever descends from a daughter whose husband is of another family belongs through that daughter.
     *
     * "by" is "father", "mother" (then "who" is that daughter), "no-father" ("who" is the one whose father is not recorded)
     * or "no-sex" ("who" is a parent who is not marked as a man or a woman). The last two mean that it is not known yet, and
     * are never guessed. Null for those who do not descend from the forefather, such as husbands and wives.
     *
     * @return array{by: string, who: int}|null
     */
    public function through(int $id): ?array
    {
        $this->load();
        if ($this->family === null) {
            $this->head = $this->root();
            $this->family = $this->head ? array_fill_keys([$this->head, ...$this->descendants($this->head)], true) : [];
            $this->through = $this->head ? [$this->head => ['by' => 'father', 'who' => $this->head]] : [];
        }
        if (! isset($this->family[$id]) || array_key_exists($id, $this->through)) {
            return $this->through[$id] ?? null;
        }
        $this->through[$id] = null; // a wrong link that makes a circle must not hang the page

        ['m' => $father, 'f' => $mother, '' => $unmarked] = $this->parentsBySex($id);
        $within = fn (?int $parent) => $parent !== null && isset($this->family[$parent]);

        return $this->through[$id] = match (true) {
            $within($father) => $this->through($father),
            // With the forefather as a parent there is nothing to ask.
            $unmarked !== null && $unmarked === $this->head => $this->through[$unmarked],
            $within($unmarked) => ['by' => 'no-sex', 'who' => $unmarked],
            ! $within($mother) => null,
            $father === null => ['by' => 'no-father', 'who' => $id],
            default => ($above = $this->through($mother)) && $above['by'] === 'mother' ? $above : ['by' => 'mother', 'who' => $mother],
        };
    }

    /** @return array<int, array{by: string, who: int}> what through() says of everyone who descends from the forefather */
    public function throughAll(): array
    {
        $this->load();

        return array_filter(array_map($this->through(...), array_combine($all = array_keys($this->sex), $all)));
    }

    /** @return array<int, int[]> the children whose father is not recorded, by their mother */
    public function fatherless(): array
    {
        $found = [];
        foreach ($this->throughAll() as $id => $one) {
            if ($one['by'] === 'no-father' && $one['who'] === $id) {
                $found[$this->parentsBySex($id)['f']][] = $id;
            }
        }

        return $found;
    }

    /** The recorded father of someone who belongs through the mother and whose father is of another family. */
    public function fatherOutside(int $id): ?int
    {
        $father = ($this->through($id)['by'] ?? '') === 'mother' ? $this->parentsBySex($id)['m'] : null;

        return $father !== null && ! isset($this->family[$father]) ? $father : null;
    }

    /** @return array{m: ?int, f: ?int, '': ?int} the father, the mother, and a parent of whom it is not known */
    private function parentsBySex(int $id): array
    {
        $found = ['m' => null, 'f' => null, '' => null];
        foreach ($this->parents[$id] ?? [] as $parent) {
            $as = ['father' => 'm', 'mother' => 'f'][$this->roles[$id][$parent] ?? ''] ?? $this->sex[$parent] ?? '';
            // Of two that could be the same parent, the one who descends from the forefather counts.
            if ($found[$as] === null || ! isset($this->family[$found[$as]])) {
                $found[$as] = $parent;
            }
        }
        // Of two parents one is the father and one the mother, so knowing one is enough.
        if ($found[''] !== null && ($found['m'] === null) !== ($found['f'] === null)) {
            $found[$found['m'] === null ? 'm' : 'f'] = $found[''];
            $found[''] = null;
        }

        return $found;
    }

    /** One line from the person up to the root or the top, oldest first. */
    public function line(int $id, ?int $root = null): array
    {
        $paths = $this->paths($id);
        usort($paths, fn ($a, $b) => [end($b) === $root, count($b)] <=> [end($a) === $root, count($a)]);

        return array_reverse($paths[0]);
    }

    /**
     * Everyone a custodian looks after: the head of the house, the descendants, and those married to them.
     *
     * @param  int[]  $heads
     * @return int[]
     */
    public function house(array $heads): array
    {
        $this->load();
        $house = $heads;
        foreach ($heads as $head) {
            array_push($house, ...$this->descendants($head));
        }
        foreach ($house as $id) {
            array_push($house, ...($this->spouses[$id] ?? []));
        }

        return array_values(array_unique($house));
    }

    /** Parents, grandparents, children, grandchildren, brothers and sisters, husband or wife, aunts and uncles, nieces and nephews, first cousins. */
    public function close(int $a, int $b): bool
    {
        if ($a === $b || $this->married($a, $b)) {
            return true;
        }

        foreach ($this->links($a, $b) as $link) {
            if ($link['up'] <= 2 && $link['down'] <= 2) {
                return true;
            }
        }

        return false;
    }

    /** Every way up from a person. Each one starts with the person. */
    private function paths(int $id): array
    {
        $this->load();
        $all = [];
        $climb = function (int $id, array $path) use (&$climb, &$all) {
            if (in_array($id, $path, true)) {
                return; // a wrong link that makes a circle must not hang the page
            }
            $path[] = $id;
            $all[] = $path;
            foreach ($this->parents[$id] ?? [] as $parent) {
                $climb($parent, $path);
            }
        };
        $climb($id, []);

        return $all;
    }

    /**
     * Every line that joins two people, nearest first. "up" counts the steps from the first person to the
     * shared ancestors, "down" the steps from them to the second person.
     *
     * @return array<int, array{up: int, down: int, shared: int[], first: int[], second: int[]}>
     */
    public function links(int $a, int $b): array
    {
        $found = [];

        foreach ($this->paths($a) as $x) {
            foreach ($this->paths($b) as $y) {
                if (end($x) === end($y) && ! array_intersect(array_slice($x, 0, -1), $y)) {
                    $found[] = [$x, $y];
                }
            }
        }
        usort($found, fn ($m, $n) => count($m[0]) + count($m[1]) <=> count($n[0]) + count($n[1]));

        $links = [];
        foreach ($found as [$x, $y]) {
            $shared = array_pop($x);
            array_pop($y);
            $key = implode(',', $x).'|'.implode(',', $y);
            // A father and a mother shared by the same two lines count as one link.
            if (isset($links[$key]) && $x && $y) {
                $links[$key]['shared'][] = $shared;
            } else {
                $links[$x && $y ? $key : $key.'|'.$shared] = ['up' => count($x), 'down' => count($y), 'shared' => [$shared], 'first' => $x, 'second' => $y];
            }
        }

        return array_values($links);
    }

    /** What the family calls the second person, seen from the first, for example "uncle (Baba)". Null when the record shows no link. */
    public function term(int $a, int $b): ?string
    {
        if ($this->married($a, $b)) {
            return $this->both($this->by($b, __('husband'), __('wife'), __('husband or wife')), $this->word($b, 'husband', 'wife'));
        }
        $link = $this->links($a, $b)[0] ?? null;

        return $link ? $this->familyTerm($link, $b) : null;
    }

    /**
     * The family counts generations, not degrees: any man one generation up on the father's side is an uncle (Baba), however far the cousin.
     * linkTerm() has the exact term.
     */
    public function familyTerm(array $link, int $person): string
    {
        ['up' => $up, 'down' => $down] = $link;
        $above = $up - $down;
        if (! $up && ! $down) {
            return $this->linkTerm($link, $person);
        }

        $word = match (true) {
            $above >= 2 => $this->word($person, 'grandparent', 'grandparent'),
            $above === 1 && ! $down => $this->word($person, 'father', 'mother'),
            $above === 1 => $this->side($link['first'][1], $person, 'fathers_brother', 'fathers_sister', 'mothers_brother', 'mothers_sister'),
            $above === 0 => $this->word($person, 'brother', 'sister'),
            $above === -1 && ! $up => $this->word($person, 'son', 'daughter'),
            $above === -1 => $this->side($link['second'][1], $person, 'brothers_son', 'brothers_daughter', 'sisters_son', 'sisters_daughter'),
            $above === -2 => $this->word($person, 'grandchild', 'grandchild'),
            $above === -3 => $this->word($person, 'great_grandchild', 'great_grandchild'),
            default => '',
        };
        if (app()->getLocale() !== 'en') {
            return $word ?: $this->linkTerm($link, $person);
        }
        $great = str_repeat('great-', max(0, abs($above) - 1));

        return $this->both(match (true) {
            ! $up, ! $down, $up === 1 && $down === 1 => $this->english($link, $person),
            $above > 0 => $great.$this->by($person, 'uncle', 'aunt', 'aunt or uncle'),
            $above < 0 => $great.$this->by($person, 'nephew', 'niece', 'niece or nephew'),
            default => 'cousin',
        }, $word);
    }

    /** The family's word, chosen by whether the link runs through a man or a woman. Empty when the record does not say. */
    private function side(int $through, int $person, string $man, string $woman, string $otherMan, string $otherWoman): string
    {
        return match ($this->sex[$through] ?? null) {
            'm' => $this->word($person, $man, $woman),
            'f' => $this->word($person, $otherMan, $otherWoman),
            default => '',
        };
    }

    /** The family's own word from Words for relatives. Both words when the record does not say whether the person is a man or a woman. */
    private function word(int $person, string $male, string $female): string
    {
        $this->load();
        [$m, $f] = array_map(fn (string $key) => ($word = trim((string) (config('family.words')[$key] ?? ''))) === '' ? '' : __($word), [$male, $female]);

        return match ($this->sex[$person] ?? null) {
            'm' => $m,
            'f' => $f,
            default => implode(' / ', array_unique(array_filter([$m, $f]))),
        };
    }

    private function both(string $english, string $word): string
    {
        return app()->getLocale() === 'en' ? $english.($word === '' ? '' : " ($word)") : ($word ?: $english);
    }

    /** The exact term, by the steps up to the shared ancestor and down again. */
    public function linkTerm(array $link, int $person): string
    {
        return app()->getLocale() === 'en' ? $this->english($link, $person) : $this->described($link, $person);
    }

    /**
     * Cousins of different generations: who stands above whom, and which parent or grandparent of the younger one is on the same level as the elder one.
     *
     * @return array{apart: int, elder: int, younger: int, peer: int, role: string, term: string}|null
     */
    public function gap(array $link, int $first, int $second): ?array
    {
        ['up' => $up, 'down' => $down] = $link;
        if ($up === $down || min($up, $down) < 2) {
            return null;
        }
        $apart = abs($up - $down);
        [$elder, $younger, $line] = $down > $up ? [$first, $second, $link['second']] : [$second, $first, $link['first']];
        $peer = $line[$apart];

        return [
            'apart' => $apart, 'elder' => $elder, 'younger' => $younger, 'peer' => $peer,
            'role' => $this->linkTerm(['up' => $apart, 'down' => 0], $peer),
            'term' => $this->linkTerm(['up' => min($up, $down), 'down' => min($up, $down)], $peer),
        ];
    }

    private function by(?int $id, string $male, string $female, string $unknown): string
    {
        $this->load();

        return ['m' => $male, 'f' => $female][$this->sex[$id] ?? ''] ?? $unknown;
    }

    private function english(array $link, int $person): string
    {
        ['up' => $up, 'down' => $down] = $link;
        $is = fn (string $m, string $f, string $u) => $this->by($person, $m, $f, $u);
        $great = fn (int $steps) => $steps > 1 ? str_repeat('great-', $steps - 2).'grand' : '';

        if (! $up && ! $down) {
            return 'the same person';
        }
        if (! $up) {
            return $great($down).$is('son', 'daughter', 'child');
        }
        if (! $down) {
            return $great($up).$is('father', 'mother', 'parent');
        }
        if ($up === 1 && $down === 1) {
            return $is('brother', 'sister', 'brother or sister');
        }
        if ($up === 1) {
            return str_repeat('great-', $down - 2).$is('nephew', 'niece', 'niece or nephew');
        }
        if ($down === 1) {
            return str_repeat('great-', $up - 2).$is('uncle', 'aunt', 'aunt or uncle');
        }

        $degree = min($up, $down) - 1;
        $apart = abs($up - $down);
        $names = [1 => 'first', 'second', 'third', 'fourth', 'fifth', 'sixth', 'seventh', 'eighth'];

        return ($names[$degree] ?? $degree.'th').' cousin'.($apart ? ', '.(['', 'once', 'twice'][$apart] ?? $apart.' times').' removed' : '');
    }

    /** Hausa says how the link runs, until elders confirm which kinship words the family wants. */
    private function described(array $link, int $person): string
    {
        ['up' => $up, 'down' => $down] = $link;
        $is = fn (string $m, string $f, string $u) => $this->by($person, $m, $f, $u);

        if (! $up && ! $down) {
            return __('the same person');
        }
        if (! $up) {
            return match ($down) {
                1 => $is(__('son'), __('daughter'), __('child')),
                2 => __('grandchild'),
                3 => __('great-grandchild'),
                default => __('descendant :count generations down', ['count' => $down]),
            };
        }
        if (! $down) {
            return match ($up) {
                1 => $is(__('father'), __('mother'), __('parent')),
                2 => __('grandparent'),
                default => __('ancestor :count generations up', ['count' => $up]),
            };
        }
        if ($up === 1 && $down === 1) {
            return $is(__('brother'), __('sister'), __('brother or sister'));
        }
        if ($up === 1) {
            $sibling = $this->by(end($link['second']), __('brother'), __('sister'), __('brother or sister'));

            return match ($down) {
                2 => $is(__('son of a :relative', ['relative' => $sibling]), __('daughter of a :relative', ['relative' => $sibling]), __('child of a :relative', ['relative' => $sibling])),
                3 => __('grandchild of a :relative', ['relative' => $sibling]),
                default => __('descendant of a :relative, :count generations down', ['relative' => $sibling, 'count' => $down - 1]),
            };
        }
        if ($down === 1) {
            $elder = match ($up) {
                2 => $this->by(end($link['first']), __('father'), __('mother'), __('parent')),
                3 => __('grandparent'),
                default => __('ancestor :count generations up', ['count' => $up - 1]),
            };

            return $is(__('brother of a :relative', ['relative' => $elder]), __('sister of a :relative', ['relative' => $elder]), __('brother or sister of a :relative', ['relative' => $elder]));
        }

        $degree = min($up, $down) - 1;
        $apart = abs($up - $down);

        return $is(__('male cousin'), __('female cousin'), __('cousin'))
            .($degree > 1 ? __(', degree :count', ['count' => $degree]) : '')
            .($apart ? __(', :count generations apart', ['count' => $apart]) : '');
    }
}
