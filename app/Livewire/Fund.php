<?php

namespace App\Livewire;

use App\Enums\Aid;
use App\Livewire\Concerns\InFund;
use App\Livewire\Concerns\Tells;
use App\Models\FundEntry;
use App\Support\Report\FundSheet;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** The support fund: totals for every member, and the whole book for those who keep it. */
class Fund extends Component
{
    use InFund, Tells, WithPagination;

    #[Url]
    public string $year = '';

    public string $kind = FundEntry::GIVEN;

    public string $amount = '';

    public string $day = '';

    public string $purpose = '';

    public ?int $person = null;

    public string $name = '';

    public bool $named = false;

    public string $note = '';

    /** @var array<int, string> why a line is cancelled */
    public array $because = [];

    public function mount(): void
    {
        $this->day = $this->today();
    }

    private function today(): string
    {
        return now(config('family.timezone'))->format('Y-m-d');
    }

    public function updatedYear(): void
    {
        $this->resetPage();
    }

    public function record(): void
    {
        $this->keepersOnly();
        $this->amount = preg_replace('/[\s,]+/', '', $this->amount);
        $this->name = trim($this->name);
        $help = $this->kind === FundEntry::HELP;
        $this->validate([
            'kind' => ['required', Rule::in([FundEntry::GIVEN, FundEntry::HELP])],
            'amount' => ['required', 'regex:/^[1-9][0-9]{0,11}$/'],
            'day' => ['required', 'date_format:Y-m-d', 'after:1950-01-01', 'before_or_equal:'.$this->today()],
            'purpose' => [Rule::requiredIf($help), 'nullable', Rule::enum(Aid::class)],
            'person' => ['nullable', 'exists:people,id', fn ($attribute, $value, $fail) => $help && $value === auth()->user()->person_id ? $fail(__('Someone else who keeps the fund must write down help for you.')) : null],
            'name' => 'nullable|string|max:120',
            'named' => 'boolean',
            'note' => 'nullable|string|max:1000',
        ], ['amount.regex' => __('Write the amount in whole numbers, for example 25,000.'), 'day.before_or_equal' => __('This day has not come yet.')]);
        if ($help && ! $this->person && $this->name === '') {
            throw ValidationException::withMessages(['name' => __('Say who was helped. Only those who keep the fund read it.')]);
        }

        DB::transaction(function () use ($help) {
            // One after the other, so that two people cannot give out the same money.
            FundEntry::query()->lockForUpdate()->get('id');
            if ($help && (int) $this->amount > ($left = FundEntry::left())) {
                throw ValidationException::withMessages(['amount' => __('The book holds only :amount. Write down the contributions first.', ['amount' => FundEntry::money(max(0, $left))])]);
            }
            FundEntry::create([
                'kind' => $this->kind, 'amount' => (int) $this->amount, 'day' => $this->day, 'purpose' => $help ? $this->purpose : null,
                'person_id' => $this->person, 'name' => $this->person || $this->name === '' ? null : $this->name,
                'named' => ! $help && $this->named && ($this->person || $this->name !== ''), 'note' => trim($this->note) ?: null, 'user_id' => auth()->id(),
            ]);
        });

        $this->reset('amount', 'purpose', 'person', 'name', 'named', 'note');
        $this->resetPage();
        $this->say(__('It is written in the book.'));
    }

    public function cancel(int $id): void
    {
        $this->keepersOnly();
        $this->because[$id] = trim($this->because[$id] ?? '');
        $this->validate(["because.$id" => 'required|string|max:300']);
        FundEntry::counted()->findOrFail($id)->update(['cancelled_at' => now(), 'cancelled_by_id' => auth()->id(), 'cancelled_because' => $this->because[$id]]);
        unset($this->because[$id]);
        $this->say(__('The line is cancelled. It no longer counts.'));
    }

    public function excel()
    {
        $this->keepersOnly();
        $file = FundSheet::make();

        return response()->streamDownload(fn () => print ($file), 'support-fund-'.$this->today().'.xlsx');
    }

    private function keepersOnly(): void
    {
        abort_unless(FundEntry::keptBy(auth()->user()), 403);
    }

    public function render()
    {
        $viewer = auth()->user();
        $keeps = FundEntry::keptBy($viewer);
        $years = range((int) now(config('family.timezone'))->format('Y'), (int) substr((string) (FundEntry::min('day') ?? $this->today()), 0, 4));
        $year = in_array((int) $this->year, $years, true) ? (int) $this->year : null;
        $lines = fn () => FundEntry::query()->when($year, fn ($q) => $q->whereBetween('day', ["$year-01-01", "$year-12-31 23:59:59"]));
        $sum = fn (string $kind) => (int) $lines()->counted()->where('kind', $kind)->sum('amount');

        return view('livewire.fund', [
            'keeps' => $keeps, 'years' => $years, 'left' => FundEntry::left(), 'given' => $sum(FundEntry::GIVEN), 'helped' => $sum(FundEntry::HELP),
            // Never how often or when, because that could show who it was.
            'purposes' => $lines()->counted()->where('kind', FundEntry::HELP)->selectRaw('purpose, sum(amount) as total')->groupBy('purpose')->orderByDesc('total')->toBase()->get()
                ->map(fn ($row) => (object) ['label' => Aid::from($row->purpose)->label(), 'total' => (int) $row->total]),
            'givers' => $lines()->counted()->where('kind', FundEntry::GIVEN)->where('named', true)->with('person')->get()
                ->reject(fn (FundEntry $entry) => $entry->person?->name_hidden)->unique(fn (FundEntry $entry) => $entry->person_id ?? $entry->name)->sortBy(fn (FundEntry $entry) => $entry->who())->values(),
            'mine' => $viewer->person_id ? $lines()->counted()->where('person_id', $viewer->person_id)->latest('day')->latest('id')->limit(100)->get() : collect(),
            'book' => $keeps ? $lines()->with('person', 'user', 'cancelledBy')->latest('day')->latest('id')->paginate(25) : null,
        ])->title(__('Support fund'));
    }
}
