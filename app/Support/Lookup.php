<?php

namespace App\Support;

use App\Models\Person;
use App\Models\RecordQuestion;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * What the AI may look up in the record while it answers a member. Only names and how they are joined leave the site:
 * no contact details, no dates, nothing about who is living, and never a hidden name, whoever asks.
 */
class Lookup
{
    public const KINDS = ['find', 'person', 'relationship', 'me', 'history', 'questions'];

    private const MATCHES = 12;

    private const CHILDREN = 60;

    /** @var int[] the people the answer is about */
    public array $people = [];

    /** @var array<string, array{int, int}> the pairs whose relationship was worked out */
    public array $pairs = [];

    /** @var int[] everyone whose name was given away, so that a saved answer can close when one of them is hidden later */
    public array $named = [];

    public function __construct(private User $user, private Kinship $kinship) {}

    /** @param array<string, mixed> $wanted one entry of the AI's list */
    public function run(array $wanted): array|string
    {
        $words = Str::limit(is_string($wanted['words'] ?? null) ? trim($wanted['words']) : '', 120, '');
        [$a, $b] = array_map(fn ($no) => is_numeric($no) ? (int) $no : 0, [$wanted['a'] ?? 0, $wanted['b'] ?? 0]);

        // The rules for the AI are in English, so what it reads is too.
        $locale = app()->getLocale();
        app()->setLocale('en');
        try {
            return match ($wanted['do'] ?? null) {
                'find' => $this->find($words),
                'person' => $this->person($a),
                'relationship' => $this->relationship($a, $b),
                'me' => $this->me(),
                'history' => $this->history(),
                'questions' => $this->questions($words),
                default => 'There is no such look-up.',
            };
        } finally {
            app()->setLocale($locale);
        }
    }

    private function find(string $words): array|string
    {
        if ($words === '') {
            return 'Write a name in "words".';
        }
        $find = fn (bool $loose) => Person::where('people.name_hidden', false)->search($words, $loose)->with('parents.parents');
        $found = $find(false);
        $close = ! $found->exists();
        $found = $close ? $find(true) : $found;
        $total = $found->count();
        $people = $found->orderBy('name')->orderBy('record_no')->limit(self::MATCHES)->get();
        if ($total === 1) {
            $this->people[] = $people[0]->id;
        }

        return ['people_found' => $total, 'spelling' => $close && $total ? 'written a little differently' : 'as asked', 'people' => $people->map($this->brief(...))->all()];
    }

    private function person(int $no): array|string
    {
        if (! $person = $this->known($no)) {
            return 'No one in the record has this number. Use "find" first.';
        }
        $this->people[] = $person->id;
        $children = $person->children;

        return $this->brief($person) + [
            'married_to' => $person->spouses()->load('parents.parents')->map($this->brief(...))->all() ?: 'not recorded',
            'children_recorded' => $children->count(),
            'children' => $children->take(self::CHILDREN)->map(fn (Person $child) => ['number' => $child->record_no, 'name' => $this->name($child)])->all(),
            'descendants_recorded' => count($this->kinship->descendants($person->id)),
        ];
    }

    private function relationship(int $a, int $b): array|string
    {
        [$one, $two] = [$this->known($a), $this->known($b)];
        if (! $one || ! $two) {
            return 'One of these numbers is not in the record. Use "find" first.';
        }
        if ($one->is($two)) {
            return 'This is one and the same person.';
        }
        array_push($this->people, $one->id, $two->id);
        $this->pairs[$one->id.'-'.$two->id] = [$one->id, $two->id];
        if (! $term = $this->kinship->term($one->id, $two->id)) {
            return 'The record shows no link between them. A parent or a marriage may be missing.';
        }
        $link = $this->kinship->links($one->id, $two->id)[0] ?? null;
        $shared = $link && $link['up'] && $link['down'] ? Person::findMany($link['shared'])->map($this->name(...))->implode(' and ') : null;

        return array_filter([
            'result' => "{$this->name($two)} is {$this->name($one)}'s $term",
            'the_other_way' => "{$this->name($one)} is {$this->name($two)}'s ".$this->kinship->term($two->id, $one->id),
            'exact_term' => $link ? $this->kinship->linkTerm($link, $two->id) : null,
            'shared_ancestors' => $shared,
            'generations_up_to_them_from_the_first' => $shared ? $link['up'] : null,
            'generations_down_to_the_second' => $shared ? $link['down'] : null,
        ]);
    }

    private function me(): array|string
    {
        $person = $this->user->person?->load('parents.parents');
        if (! $person) {
            return 'The account of this member is not joined to a name yet. A custodian or administrator can do that.';
        }

        return $this->brief($person);
    }

    private function history(): array|string
    {
        $front = FrontPage::load();
        $founder = ($id = $this->kinship->founder()) ? Person::with('parents')->find($id) : null;

        return array_filter([
            'what_the_family_wrote' => array_map(fn (array $step) => $step['title'].': '.$step['text'], $front->story()) ?: 'nothing yet',
            'head_of_the_branches' => $founder ? $this->brief($founder) : null,
            'names_in_the_record' => Person::count(),
        ]);
    }

    private function questions(string $words): array|string
    {
        if (! config('family.office')) {
            return 'There is no records office.';
        }
        $words = array_filter(explode(' ', Text::fold($words)), fn (string $word) => mb_strlen($word) > 2);
        $questions = RecordQuestion::whereNull('settled_at')->get();
        $people = Person::whereIn('record_no', $questions->flatMap(fn (RecordQuestion $question) => $question->numbers())->unique())->get()->keyBy('record_no');

        return $questions->map(function (RecordQuestion $question) use ($words, $people) {
            $text = $question->words();
            [$asked, $detail] = array_map(fn (string $part) => preg_replace_callback('/\{(\d+)\}/', fn ($no) => isset($people[(int) $no[1]]) ? $this->name($people[(int) $no[1]]) : '…', $part), [$text['question'], $text['detail']]);
            $all = ' '.Text::fold($asked.' '.$detail);

            return ['fits' => count(array_filter($words, fn (string $word) => str_contains($all, ' '.$word))), 'question' => $asked, 'detail' => $detail];
        })->filter(fn (array $one) => $one['fits'])->sortByDesc('fits')->take(5)->map(fn (array $one) => ['question' => $one['question'], 'detail' => $one['detail']])->values()->all() ?: 'No open question has these words.';
    }

    private function known(int $no): ?Person
    {
        return Person::with('parents.parents')->where('record_no', $no)->first();
    }

    private function name(Person $person): string
    {
        if ($person->name_hidden) {
            return '(this person asked to hide the name)';
        }
        $this->named[$person->id] = $person->id;

        return $person->name;
    }

    /** @return array<string, mixed> enough to tell namesakes apart */
    private function brief(Person $person): array
    {
        $names = fn (Collection $people) => $people->map($this->name(...))->implode(' and ');

        return array_filter([
            'number' => $person->record_no,
            'name' => $this->name($person),
            'parents' => $person->parents->map(fn (Person $parent) => ['number' => $parent->record_no, 'name' => $this->name($parent)])->all(),
            'grandparents' => $names($person->parents->flatMap(fn (Person $parent) => $parent->parents)->unique('id')),
        ]);
    }
}
