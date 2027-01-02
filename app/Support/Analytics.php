<?php

namespace App\Support;

use App\Enums\Audience;
use App\Enums\Field;
use App\Enums\Level;
use App\Enums\LivingStatus;
use App\Enums\Trade;
use App\Models\ChangeRequest;
use App\Models\Citation;
use App\Models\Claim;
use App\Models\Custodian;
use App\Models\JointBuy;
use App\Models\Marriage;
use App\Models\NameSpelling;
use App\Models\Person;
use App\Models\Praise;
use App\Models\Shop;
use App\Models\ShopQuestion;
use App\Models\Talent;
use App\Models\User;
use App\Models\Want;
use App\Models\Ware;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The numbers of the analytics page. The page, the PDF and the Excel file all draw what report() gives them, so they always agree.
 *
 * A chart is: kind ("stack", "bars", "columns", "parts" or "share"), title, note, series [{label, colour}] and rows [{label, values, id?}].
 * In "parts" each row is one part of a whole. In "share" the values are percentages, with "count" beside them.
 */
class Analytics
{
    /** Men, women and what is not recorded. The first two were checked for people who see colours differently. */
    public const COLOURS = ['one' => '#008f85', 'two' => '#d46f36', 'none' => '#9fb0ae'];

    /** Words before a name that are not a name. */
    private const TITLES = ['malam', 'mallam', 'malama', 'alhaji', 'alhaja', 'hajiya', 'hajia', 'alh', 'haj', 'sheikh', 'dr', 'prof', 'engr', 'justice', 'baba', 'aunty', 'aunt', 'uncle', 'inna', 'goggo', 'gwaggo', 'hajja', 'uwar'];

    /** @var array<int, int> how deep everyone in the chosen family stands */
    private array $depth;

    /** @var array<int, object> everyone who fits the filters, by id */
    private array $set = [];

    /** @var array<int, object> */
    private array $all;

    private bool $filtered;

    /**
     * @param  ?Person  $head  count only the descendants of this person
     * @param  string  $sex  "", "m", "f" or "u" for not recorded
     * @param  string  $living  "", "late" or "other"
     * @param  int  $from  first generation to count, 0 for all
     * @param  int  $to  last generation to count, 0 for all
     * @param  string  $period  "30", "365" or "" for the use of the site
     */
    public function __construct(private Kinship $kinship, public ?Person $head = null, public string $sex = '', public string $living = '', public int $from = 0, public int $to = 0, public string $period = '365')
    {
        $this->all = Person::toBase()->get(['id', 'name', 'sex', 'living_status', 'name_hidden'])->keyBy('id')->all();
        $start = $head?->id ?? $kinship->root();
        // In the whole family the first forefather is generation 1. In one family the children are.
        $this->depth = $start ? array_map(fn (int $depth) => $depth + ($head ? 0 : 1), $kinship->generations($start)) : [];
        if ($head) {
            unset($this->depth[$head->id]);
        }
        $this->filtered = $head || $sex || $living || $from || $to;

        foreach ($this->all as $id => $person) {
            $generation = $this->depth[$id] ?? null;
            if (($head && ! $generation)
                || ($from && ($generation === null || $generation < $from)) || ($to && ($generation === null || $generation > $to))
                || ($sex && ($person->sex ?? 'u') !== $sex)
                || ($living && ($living === 'late') !== ($person->living_status === LivingStatus::Late->value))) {
                continue;
            }
            $this->set[$id] = $person;
        }
    }

    /** @return int[] the generations there are to choose from */
    public function generations(): array
    {
        return $this->depth ? range(1, max($this->depth)) : [];
    }

    public function generation(int $number): string
    {
        return $this->head
            ? [1 => __('Children'), 2 => __('Grandchildren'), 3 => __('Great-grandchildren')][$number] ?? __(':count generations down', ['count' => $number])
            : __('Generation :number', ['number' => $number]);
    }

    /** In words, for the top of the report. @return string[] */
    public function filters(): array
    {
        return array_values(array_filter([
            $this->head ? __('Descendants of :name', ['name' => $this->head->displayName()]) : __('The whole family'),
            $this->from || $this->to ? __('Generations: :from to :to', ['from' => $this->from ? $this->generation($this->from) : __('the first'), 'to' => $this->to ? $this->generation($this->to) : __('the last')]) : null,
            ['m' => __('Male'), 'f' => __('Female'), 'u' => __('Male or female not recorded')][$this->sex] ?? null,
            ['late' => __('Late'), 'other' => __('Not recorded as late')][$this->living] ?? null,
        ]));
    }

    /** @return array{sections: array<int, array{title: string, note: ?string, tiles: array, charts: array}>} */
    public function report(): array
    {
        return ['sections' => array_values(array_filter([
            ['title' => __('The family'), 'note' => null, 'tiles' => $this->familyTiles(), 'charts' => array_filter([$this->byGeneration(), $this->bySex(), $this->byLife(), $this->houses(), $this->children(), $this->names('m'), $this->names('f')])],
            ['title' => __('How complete the record is'), 'note' => __('What is still missing, so that you know where to ask.'), 'tiles' => [], 'charts' => [$this->complete()]],
            ['title' => __('Use of the site'), 'note' => $this->filtered ? __('Accounts are counted for the people chosen above. Requests and corrections are for the whole site.') : null, 'tiles' => $this->siteTiles(), 'charts' => array_filter([$this->joined(), $this->accounts(), $this->requests(), $this->corrections(), $this->languages()])],
            config('family.directory') ? ['title' => __('Skills and workplaces'), 'note' => __('Only what people show to all members is counted.'), 'tiles' => $this->talentTiles(), 'charts' => array_filter([$this->fields(), $this->levels(), $this->top('name', __('Most common skills and professions')), $this->top('place', __('Workplaces with the most relatives'))])] : null,
            config('family.market') ? ['title' => __('Family market'), 'note' => $this->filtered ? __('Adverts are counted for the people chosen above.') : null, 'tiles' => $this->marketTiles(), 'charts' => array_filter([$this->trades(), $this->adverts()])] : null,
        ]))];
    }

    private function count(callable $fits): int
    {
        return count(array_filter($this->set, $fits));
    }

    private function familyTiles(): array
    {
        $families = array_intersect_key($this->kinship->families(), $this->set);
        $levels = array_unique(array_intersect_key($this->depth, $this->set));
        $married = Marriage::where('confidence', '!=', 'disputed')->toBase()->get(['first_person_id', 'second_person_id'])
            ->filter(fn ($couple) => isset($this->set[$couple->first_person_id]) || isset($this->set[$couple->second_person_id]))->count();
        $first = $this->head ? $this->count(fn ($p) => $this->depth[$p->id] === 1) : null;
        $second = $this->head ? $this->count(fn ($p) => $this->depth[$p->id] === 2) : null;

        return array_values(array_filter([
            [$this->head ? __('Descendants') : __('Names'), number_format(count($this->set))],
            $this->head ? [__('Children'), number_format($first)] : null,
            $this->head ? [__('Grandchildren'), number_format($second)] : null,
            [__('Male'), number_format($this->count(fn ($p) => $p->sex === 'm'))],
            [__('Female'), number_format($this->count(fn ($p) => $p->sex === 'f'))],
            [__('Generations'), number_format(count($levels))],
            [__('People with children in the record'), number_format(count($families))],
            [__('Average number of children'), $families ? number_format(array_sum(array_map(count(...), $families)) / count($families), 1) : '0'],
            [__('Marriages in the record'), number_format($married)],
        ]));
    }

    /** @return array<int, array{label: string, colour: string}> */
    private function sexes(): array
    {
        return [['label' => __('Male'), 'colour' => 'one'], ['label' => __('Female'), 'colour' => 'two'], ['label' => __('Not recorded'), 'colour' => 'none']];
    }

    private function split(array $people): array
    {
        $count = array_count_values(array_map(fn ($p) => $p->sex ?? 'u', $people));

        return [$count['m'] ?? 0, $count['f'] ?? 0, $count['u'] ?? 0];
    }

    private function byGeneration(): ?array
    {
        $levels = [];
        foreach ($this->set as $id => $person) {
            $levels[$this->depth[$id] ?? 0][] = $person;
        }
        ksort($levels);
        $outside = $levels[0] ?? [];
        unset($levels[0]);
        $rows = array_map(fn (int $level) => ['label' => $this->generation($level), 'values' => $this->split($levels[$level])], array_keys($levels));
        if ($outside) {
            $rows[] = ['label' => __('Outside this line'), 'values' => $this->split($outside)];
        }

        return $rows ? ['kind' => 'stack', 'wide' => true, 'title' => __('People in each generation'), 'note' => $outside ? __('Outside this line are husbands and wives from other families, and names that are not linked to a parent yet.') : null, 'series' => $this->sexes(), 'rows' => $rows] : null;
    }

    private function parts(string $title, array $parts, ?string $note = null): ?array
    {
        return array_sum(array_column($parts, 1)) ? ['kind' => 'parts', 'title' => $title, 'note' => $note, 'series' => array_map(fn ($part) => ['label' => $part[0], 'colour' => $part[2]], $parts), 'rows' => array_map(fn ($part) => ['label' => $part[0], 'values' => [$part[1]]], $parts)] : null;
    }

    private function bySex(): ?array
    {
        [$men, $women, $none] = $this->split($this->set);

        return $this->parts(__('Male and female'), [[__('Male'), $men, 'one'], [__('Female'), $women, 'two'], [__('Not recorded'), $none, 'none']]);
    }

    private function byLife(): ?array
    {
        $count = array_count_values(array_column($this->set, 'living_status'));

        return $this->parts(__('Living and late'), [[__('Living'), $count['living'] ?? 0, 'one'], [__('Late'), $count['late'] ?? 0, 'two'], [__('Not recorded'), $count['unknown'] ?? 0, 'none']]);
    }

    private function bars(string $title, array $rows, ?string $note = null, array $more = []): ?array
    {
        return $rows ? ['kind' => 'bars', 'title' => $title, 'note' => $note, 'series' => [['label' => __('Number'), 'colour' => 'one']], 'rows' => $rows] + $more : null;
    }

    /** The children of the founder, or of the chosen person, with everyone below them. By name, so that no house comes first for its size. */
    private function heads(): Collection
    {
        $start = $this->head?->id ?? $this->kinship->founder();
        $ids = $this->kinship->families()[$start] ?? [];

        return Person::whereIn('id', $ids)->get()->map(fn (Person $person) => ['person' => $person, 'ids' => [$person->id, ...$this->kinship->descendants($person->id)]])
            ->sortBy(fn (array $house) => Text::fold($house['person']->displayName()))->values();
    }

    private function houses(): ?array
    {
        $rows = $this->heads()->map(fn (array $house) => ['label' => $house['person']->displayName(), 'values' => [count(array_intersect_key($this->set, array_flip($house['ids'])))], 'id' => count($house['ids']) > 1 ? $house['person']->id : null])->all();

        return $this->bars($this->head ? __('Families of the children') : __('Houses of the family'), $rows, __('Each with everyone who descends from it, in alphabetical order. Someone who descends from two is counted in both.'), ['go' => true]);
    }

    private function children(): ?array
    {
        $count = array_count_values(array_map(fn (array $children) => min(10, count($children)), array_intersect_key($this->kinship->families(), $this->set)));
        if (! $count) {
            return null;
        }

        return ['kind' => 'columns', 'title' => __('How many children people have'), 'note' => __('Only people with children in the record.'), 'series' => [['label' => __('People'), 'colour' => 'one']], 'axis' => __('Children'),
            'rows' => array_map(fn (int $number) => ['label' => $number === 10 ? '10+' : (string) $number, 'values' => [$count[$number] ?? 0]], range(1, max(array_keys($count))))];
    }

    /** The first word of a name that is not a title such as "Alhaji". */
    public static function firstName(string $name): ?string
    {
        foreach (preg_split('/[\s(),]+/u', $name, -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $key = Text::fold($word);
            if ($key !== '' && ! in_array($key, self::TITLES, true)) {
                return $word;
            }
        }

        return null;
    }

    private function names(string $sex): ?array
    {
        $names = [];
        foreach ($this->set as $person) {
            if ($person->sex !== $sex || $person->name_hidden) {
                continue;
            }
            if ($word = self::firstName($person->name)) {
                $names[Text::fold($word)][] = $word;
            }
        }
        $names = array_filter($names, fn (array $same) => count($same) > 1);
        uksort($names, fn ($a, $b) => count($names[$b]) <=> count($names[$a]) ?: strcmp((string) $a, (string) $b));
        $rows = array_map(function (array $same) {
            $spellings = array_count_values($same);
            arsort($spellings);
            $name = (string) array_key_first($spellings);

            return ['label' => app()->getLocale() === 'ha-Arab' ? NameSpelling::ajami($name) : $name, 'values' => [count($same)]];
        }, array_slice(array_values($names), 0, 10));

        $chart = $this->bars($sex === 'm' ? __('Most common names of men') : __('Most common names of women'), $rows);
        if ($chart) {
            $chart['series'][0]['colour'] = $sex === 'm' ? 'one' : 'two';
        }

        return $chart;
    }

    private function complete(): array
    {
        $origins = $this->kinship->origins();
        $sourced = array_flip(Citation::where('about', 'record')->distinct()->pluck('person_id')->all());
        $total = count($this->set);
        $rows = [];
        foreach ([
            [__('A father or mother is recorded'), fn ($p) => isset($origins[$p->id])],
            [__('Both parents are recorded'), fn ($p) => count($origins[$p->id] ?? []) > 1],
            [__('Male or female is recorded'), fn ($p) => $p->sex !== null],
            [__('Living or late is recorded'), fn ($p) => $p->living_status !== 'unknown'],
            [__('It says where the name comes from'), fn ($p) => isset($sourced[$p->id])],
        ] as [$label, $fits]) {
            $count = $this->count($fits);
            $rows[] = ['label' => $label, 'values' => [$total ? round(100 * $count / $total, 1) : 0], 'count' => $count];
        }

        return ['kind' => 'share', 'wide' => true, 'title' => __('Share of the names'), 'note' => null, 'series' => [['label' => __('Percent'), 'colour' => 'one']], 'rows' => $rows];
    }

    private function members(): Collection
    {
        return once(fn () => User::whereNotNull('approved_at')->toBase()->get(['person_id', 'approved_at', 'locale'])
            ->when($this->filtered, fn (Collection $users) => $users->filter(fn ($user) => isset($this->set[$user->person_id ?? 0]))->values()));
    }

    private function since(): ?Carbon
    {
        return ['30' => now()->subDays(30), '365' => now()->subYear()][$this->period] ?? null;
    }

    private function siteTiles(): array
    {
        $possible = $this->count(fn ($p) => $p->living_status !== 'late');
        $joined = $this->members()->whereNotNull('person_id')->count();

        return [
            [__('Members with an account'), number_format($this->members()->count())],
            [__('Share of the names not recorded as late'), ($possible ? number_format(100 * $joined / $possible, 1) : '0').'%'],
            [__('Custodians'), number_format(Custodian::distinct()->count('user_id'))],
        ];
    }

    private function joined(): ?array
    {
        $days = $this->period === '30';

        return $this->over($this->members()->pluck('approved_at'), $days ? __('New members each day') : __('New members each month'), __('New members'));
    }

    /** One column for each month, or for each day when the last 30 days are chosen. */
    private function over(Collection $dates, string $title, string $label): ?array
    {
        $zone = config('family.timezone');
        $days = $this->period === '30';
        $dates = $dates->map(fn ($date) => Carbon::parse($date, 'UTC')->timezone($zone))->sort();
        $from = ($this->since() ?? $dates->first())?->copy()->timezone($zone);
        if (! $from || $dates->isEmpty()) {
            return null;
        }
        $key = $days ? 'Y-m-d' : 'Y-m';
        $count = $dates->countBy(fn (Carbon $date) => $date->format($key));
        $rows = [];
        // A year of months, or more when the site is older.
        for ($at = $days ? $from->startOfDay() : $from->startOfMonth(); $at->lte(now()->timezone($zone)); $days ? $at->addDay() : $at->addMonth()) {
            $rows[] = ['label' => $at->format($days ? 'j/n' : 'n/y'), 'values' => [$count[$at->format($key)] ?? 0]];
        }

        return ['kind' => 'columns', 'wide' => true, 'title' => $title, 'note' => null, 'series' => [['label' => $label, 'colour' => 'one']], 'axis' => $days ? __('Day and month') : __('Month and year'), 'rows' => array_slice($rows, -60)];
    }

    private function accounts(): ?array
    {
        $people = array_flip($this->members()->pluck('person_id')->filter()->all());
        $rows = $this->heads()->map(fn (array $house) => ['label' => $house['person']->displayName(), 'values' => [count(array_intersect_key($people, array_flip($house['ids'])))]])->all();

        return $people ? $this->bars($this->head ? __('Members in the families of the children') : __('Members in each house'), $rows) : null;
    }

    private function requests(): ?array
    {
        $claims = Claim::with('user')->when($this->since(), fn ($q, $since) => $q->where('created_at', '>=', $since))->get();

        return $claims->isEmpty() ? null : $this->bars(__('People who asked to join'), [
            ['label' => __('Let in'), 'values' => [$claims->where('status', 'approved')->count()]],
            ['label' => __('Waiting, email confirmed'), 'values' => [$claims->filter(fn ($c) => $c->status === 'waiting' && $c->user->hasVerifiedEmail())->count()]],
            ['label' => __('Waiting, email not confirmed'), 'values' => [$claims->filter(fn ($c) => $c->status === 'waiting' && ! $c->user->hasVerifiedEmail())->count()]],
            ['label' => __('Not let in'), 'values' => [$claims->where('status', 'refused')->count()]],
        ]);
    }

    private function corrections(): ?array
    {
        $count = ChangeRequest::when($this->since(), fn ($q, $since) => $q->where('created_at', '>=', $since))->toBase()->selectRaw('status, count(*) as number')->groupBy('status')->pluck('number', 'status');

        return $count->isEmpty() ? null : $this->bars(__('Suggested corrections'), [
            ['label' => __('Accepted'), 'values' => [(int) ($count['approved'] ?? 0)]],
            ['label' => __('Waiting'), 'values' => [(int) ($count['waiting'] ?? 0)]],
            ['label' => __('Passed to an elder'), 'values' => [(int) ($count['elder'] ?? 0)]],
            ['label' => __('Not accepted'), 'values' => [(int) ($count['refused'] ?? 0)]],
        ]);
    }

    private function languages(): ?array
    {
        $count = $this->members()->countBy(fn ($user) => $user->locale ?? config('family.locale'));

        return $count->isEmpty() ? null : $this->bars(__('Language that members use'), array_map(fn (string $locale) => ['label' => config("family.locales.$locale.label"), 'values' => [$count[$locale] ?? 0]], array_keys(config('family.locales'))));
    }

    /** What people wrote for all members, while their access is on and their name is not hidden. */
    private function talents(): Collection
    {
        return once(fn () => Talent::where('audience', Audience::Members)->join('users', 'users.id', '=', 'talents.user_id')->join('people', 'people.id', '=', 'users.person_id')
            ->whereNotNull('users.approved_at')->where('people.name_hidden', false)->toBase()
            ->get(['talents.user_id', 'users.person_id', 'talents.kind', 'talents.name', 'talents.name_key', 'talents.place', 'talents.place_key', 'talents.field', 'talents.level'])
            ->when($this->filtered, fn (Collection $talents) => $talents->filter(fn ($talent) => isset($this->set[$talent->person_id]))->values()));
    }

    private function talentTiles(): array
    {
        $all = $this->talents();

        return [
            [__('People who wrote something'), number_format($all->unique('user_id')->count())],
            [__('Workplaces'), number_format($all->where('kind', 'work')->pluck('place_key')->filter()->unique()->count())],
            [__('Skills and professions'), number_format($all->where('kind', '!=', 'education')->unique('name_key')->count())],
            [__('Open to giving advice'), number_format(User::whereIn('id', $all->pluck('user_id')->unique())->whereHas('profile', fn ($q) => $q->where('advises', true))->count())],
        ];
    }

    /** How many different people there are for each value. */
    private function people(Collection $talents, string $column): Collection
    {
        return $talents->groupBy($column)->map(fn (Collection $same) => $same->unique('user_id')->count());
    }

    private function fields(): ?array
    {
        $count = $this->people($this->talents(), 'field');

        return $this->bars(__('People in each field'), collect(Field::cases())->filter(fn (Field $field) => isset($count[$field->value]))->map(fn (Field $field) => ['label' => $field->label(), 'values' => [$count[$field->value]]])->sortByDesc(fn ($row) => $row['values'][0])->values()->all(), __('Someone with work and skills in two fields is counted in both.'));
    }

    private function levels(): ?array
    {
        $count = $this->people($this->talents()->where('kind', 'education'), 'level');

        return $this->bars(__('Education'), collect(Level::cases())->filter(fn (Level $level) => isset($count[$level->value]))->map(fn (Level $level) => ['label' => $level->label(), 'values' => [$count[$level->value]]])->values()->all(), __('Someone who wrote two levels is counted in both.'));
    }

    private function top(string $column, string $title): ?array
    {
        $rows = $this->talents()->filter(fn ($talent) => $talent->{$column.'_key'} !== null && ($column === 'place' ? $talent->kind === 'work' : $talent->kind !== 'education'))->groupBy($column.'_key')
            ->map(fn (Collection $same) => ['label' => $same->countBy($column)->sortDesc()->keys()->first(), 'values' => [$same->unique('user_id')->count()]])
            ->sort(fn ($a, $b) => $b['values'][0] <=> $a['values'][0] ?: strcmp($a['label'], $b['label']))->take(10)->values()->all();

        return $this->bars($title, $rows);
    }

    private function shops(): Collection
    {
        return once(fn () => Shop::join('users', 'users.id', '=', 'shops.user_id')->toBase()->get(['shops.id', 'shops.trade', 'shops.open', 'shops.stopped_at', 'shops.created_at', 'users.person_id', 'users.approved_at'])
            ->when($this->filtered, fn (Collection $shops) => $shops->filter(fn ($shop) => isset($this->set[$shop->person_id ?? 0]))->values()));
    }

    /** What the people chosen above wrote in this part of the market. */
    private function written(string $model): Collection
    {
        return once(fn () => $model::with('user:id,person_id')->get())->when($this->filtered, fn (Collection $all) => $all->filter(fn ($one) => isset($this->set[$one->user->person_id ?? 0])));
    }

    private function marketTiles(): array
    {
        $ids = $this->shops()->pluck('id');
        $wares = Ware::whereIn('shop_id', $ids)->toBase()->pluck('kind')->countBy();

        return [
            [__('Adverts in the market'), number_format($ids->count())],
            [__('Adverts that members see now'), number_format($this->shops()->filter(fn ($shop) => $shop->open && ! $shop->stopped_at && $shop->approved_at)->count())],
            [__('Products'), number_format($wares['product'] ?? 0)],
            [__('Services'), number_format($wares['service'] ?? 0)],
            [__('Questions to sellers'), number_format(ShopQuestion::whereIn('shop_id', $ids)->count())],
            [__('Questions answered'), number_format(ShopQuestion::whereIn('shop_id', $ids)->whereNotNull('answer')->count())],
            [__('Recommendations of sellers'), number_format(Praise::whereIn('shop_id', $ids)->count())],
            ...config('family.wants') ? [[__('Requests to the family'), number_format($this->written(Want::class)->count())], [__('Requests where something was found'), number_format($this->written(Want::class)->whereNotNull('found_at')->count())]] : [],
            ...config('family.joint_buys') ? [[__('Bought together'), number_format($this->written(JointBuy::class)->count())], [__('Bought together, enough joined'), number_format($this->written(JointBuy::class)->whereNotNull('reached_at')->count())]] : [],
        ];
    }

    private function trades(): ?array
    {
        $count = $this->shops()->countBy('trade');

        return $this->bars(__('Adverts for each kind of business'), collect(Trade::cases())->filter(fn (Trade $trade) => isset($count[$trade->value]))->map(fn (Trade $trade) => ['label' => $trade->label(), 'values' => [$count[$trade->value]]])->sortByDesc(fn ($row) => $row['values'][0])->values()->all());
    }

    private function adverts(): ?array
    {
        return $this->over($this->shops()->pluck('created_at'), $this->period === '30' ? __('New adverts each day') : __('New adverts each month'), __('New adverts'));
    }
}
