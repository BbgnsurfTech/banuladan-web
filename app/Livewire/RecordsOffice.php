<?php

namespace App\Livewire;

use App\Livewire\Concerns\KeepsDraft;
use App\Livewire\Concerns\SlowsDown;
use App\Livewire\Concerns\Tells;
use App\Models\Person;
use App\Models\RecordQuestion;
use App\Support\Text;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** The open questions about the record. Whoever knows the history answers, and a custodian, elder or administrator settles them. */
class RecordsOffice extends Component
{
    use KeepsDraft, SlowsDown, Tells, WithPagination;

    private const PAGE = 10;

    private const LISTS = ['open', 'mine', 'answered', 'settled'];

    #[Url]
    public string $list = 'open';

    #[Url(as: 'q')]
    public string $search = '';

    /** The question whose form is open. */
    #[Url]
    public ?int $open = null;

    public string $note = '';

    public string $heard_from = '';

    /** The question that is being settled. */
    public ?int $settling = null;

    public string $outcome = '';

    /** A new question from someone who decides on the record. */
    public bool $asking = false;

    /** @var array{question: string, detail: string, choices: string} */
    public array $new = ['question' => '', 'detail' => '', 'choices' => ''];

    public ?int $about = null;

    public string $done = '';

    public function boot(): void
    {
        abort_unless(config('family.office'), 404);
    }

    public function mount(): void
    {
        if ($wanted = $this->open) {
            $this->open = null;
            // A link to one question shows the page of the list where it stands.
            if (! RecordQuestion::whereNull('settled_at')->whereKey($wanted)->exists()) {
                return;
            }
            $this->list = 'open';
            $place = $this->found()->search(fn (RecordQuestion $question) => $question->id === $wanted);
            $this->setPage(intdiv((int) $place, self::PAGE) + 1);
            $this->write($wanted);
        }
    }

    public function updated(string $what): void
    {
        if (in_array($what, ['list', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function show(string $list): void
    {
        $this->list = $list;
        $this->shut();
        $this->resetPage();
    }

    /** Opens the form with what they wrote before. */
    public function write(int $id): void
    {
        $question = $this->question($id);
        if ($this->open) {
            $this->storeDraft();
        }
        $this->resetValidation();
        $this->open = $question->id;
        $this->reset('settling', 'outcome');
        $this->startOver();
        $this->openDraft();
    }

    /** One press is an answer already. Words can follow. */
    public function choose(int $id, int $choice): void
    {
        $question = $this->question($id);
        abort_unless(isset($question->words()['choices'][$choice]), 404);
        $this->slowDown('answer-'.auth()->id(), 300, 'note');
        $answer = $question->answers()->updateOrCreate(['user_id' => auth()->id()], ['choice' => $choice]);
        if ($this->open !== $id) {
            $this->write($id);
        }
        $this->done = $answer->note ? __('Your answer is saved.') : __('Your answer is saved. If you know more, write it below the question.');
    }

    public function save(): void
    {
        $question = $this->question((int) $this->open);
        $this->note = trim($this->note);
        $this->heard_from = trim($this->heard_from);
        $this->validate(['note' => 'required|string|max:3000', 'heard_from' => 'nullable|string|max:120'], ['note.required' => __('Write what you know first.')]);
        $this->slowDown('answer-'.auth()->id(), 300, 'note');
        $question->answers()->updateOrCreate(['user_id' => auth()->id()], ['note' => $this->note, 'heard_from' => $this->heard_from ?: null]);
        $this->forgetDraft();
        $this->shut();
        $this->done = __('Thank you. Your answer is saved. You can change it at any time.');
    }

    public function takeBack(int $id): void
    {
        $this->question($id)->answers()->where('user_id', auth()->id())->delete();
        $this->open = $id;
        $this->forgetDraft();
        $this->shut();
        $this->done = __('Your answer is removed.');
    }

    public function shut(): void
    {
        $this->resetValidation();
        $this->reset('open', 'note', 'heard_from', 'settling', 'outcome', 'draftFrom');
    }

    public function startSettling(int $id): void
    {
        abort_unless($this->question($id)->settledBy(auth()->user()), 403);
        $this->shut();
        $this->settling = $id;
    }

    public function settle(): void
    {
        $question = $this->question((int) $this->settling);
        abort_unless($question->settledBy(auth()->user()), 403);
        $this->outcome = trim($this->outcome);
        $this->validate(['outcome' => 'required|string|max:1000'], ['outcome.required' => __('Write what is right. Every member can read it.')]);
        $question->update(['outcome' => $this->outcome, 'settled_at' => now(), 'settled_by_id' => auth()->id()]);
        $this->shut();
        $this->done = __('This question is settled. If the record is still different, open the person and suggest the correction.');
    }

    public function reopen(int $id): void
    {
        $question = RecordQuestion::whereNotNull('settled_at')->findOrFail($id);
        abort_unless($question->settledBy(auth()->user()), 403);
        $question->update(['settled_at' => null, 'settled_by_id' => null, 'outcome' => null]);
        $this->done = __('This question is open again.');
    }

    public function ask(): void
    {
        abort_unless(auth()->user()->decides(), 403);
        $this->new = array_map(fn ($text) => is_string($text) ? trim($text) : '', $this->new) + ['question' => '', 'detail' => '', 'choices' => ''];
        // A number in braces would show the name of that record.
        $plain = fn ($attribute, $value, $fail) => preg_match('/[{}]/', $value) ? $fail(__('Please write it without curly brackets.')) : null;
        $this->validate(['new.question' => ['required', 'string', 'max:250', $plain], 'new.detail' => ['nullable', 'string', 'max:1000', $plain], 'new.choices' => ['nullable', 'string', 'max:500', $plain]]);
        $choices = array_values(array_unique(array_filter(array_map(trim(...), explode("\n", $this->new['choices'])), filled(...))));
        if (count($choices) > RecordQuestion::CHOICES) {
            $this->addError('new.choices', __('Give at most :count answers to choose from.', ['count' => RecordQuestion::CHOICES]));

            return;
        }
        $person = $this->about ? Person::visibleTo(auth()->user())->findOrFail($this->about) : null;
        RecordQuestion::create([
            'texts' => [app()->getLocale() => ['question' => $this->new['question'], 'detail' => $this->new['detail'], 'choices' => $choices]],
            'people' => $person ? [$person->record_no] : [],
            'user_id' => auth()->id(),
        ]);
        $this->reset('asking', 'new', 'about');
        $this->done = __('Your question is in the records office. Members can answer it now.');
    }

    /** Only while nobody has answered. After that it is settled instead, so that no answer is lost. */
    public function remove(int $id): void
    {
        $question = $this->question($id);
        abort_unless($question->settledBy(auth()->user()) || $question->user_id === auth()->id(), 403);
        abort_if($question->answers()->exists(), 403);
        $question->delete();
        $this->done = __('The question is deleted.');
    }

    private function question(int $id): RecordQuestion
    {
        return RecordQuestion::whereNull('settled_at')->findOrFail($id);
    }

    protected function draftForm(): ?string
    {
        return $this->open ? 'answer-'.$this->open : null;
    }

    protected function draftData(): ?array
    {
        $saved = auth()->user()->recordAnswers()->where('record_question_id', $this->open)->first();
        $same = trim($this->note) === (string) $saved?->note && trim($this->heard_from) === (string) $saved?->heard_from;

        return $same || (trim($this->note) === '' && trim($this->heard_from) === '') ? null : $this->only('note', 'heard_from');
    }

    protected function useDraft(array $data): void
    {
        $this->note = (string) ($data['note'] ?? '');
        $this->heard_from = (string) ($data['heard_from'] ?? '');
    }

    protected function startOver(): void
    {
        $saved = auth()->user()->recordAnswers()->where('record_question_id', $this->open)->first();
        $this->note = (string) $saved?->note;
        $this->heard_from = (string) $saved?->heard_from;
    }

    protected function afterDraft()
    {
        $this->shut();
        $this->say($this->keptWords());

        return null;
    }

    /** @return Collection<int, RecordQuestion> */
    private function found(): Collection
    {
        $mine = fn ($answers) => $answers->where('user_id', auth()->id());
        $questions = RecordQuestion::query()
            ->when($this->list === 'settled', fn ($q) => $q->whereNotNull('settled_at')->orderByDesc('settled_at'), fn ($q) => $q->whereNull('settled_at'))
            ->when($this->list === 'mine', fn ($q) => $q->whereHas('answers', $mine))
            ->when($this->list === 'answered' && auth()->user()->decides(), fn ($q) => $q->whereHas('answers'))
            ->orderBy('id')->get();
        $words = array_filter(explode(' ', Text::fold($this->search)), filled(...));
        if (! $words) {
            return $questions;
        }
        $people = $this->people($questions);

        return $questions->filter(function (RecordQuestion $question) use ($words, $people) {
            $text = $question->words();
            $about = collect($question->people)->map(fn (int $no) => ($people[$no] ?? null)?->displayName())->implode(' ');
            $all = ' '.Text::fold(RecordQuestion::withNames($text['question'].' '.$text['detail'], $people).' '.$about);

            return ! array_filter($words, fn (string $word) => ! str_contains($all, ' '.$word));
        })->values();
    }

    /** @return Collection<int, Person> by record number */
    private function people(Collection $questions): Collection
    {
        return Person::with('parents')->whereIn('record_no', $questions->flatMap(fn (RecordQuestion $question) => $question->numbers())->unique())->get()->keyBy('record_no');
    }

    public function render()
    {
        $viewer = auth()->user();
        if (! in_array($this->list, self::LISTS, true) || ($this->list === 'answered' && ! $viewer->decides())) {
            $this->list = 'open';
        }
        $found = $this->found();
        $page = min($this->getPage(), max(1, (int) ceil($found->count() / self::PAGE)));
        $shown = $found->forPage($page, self::PAGE)->values();
        $shown = $shown->isEmpty() ? $shown : $shown->toQuery()->with(['answers' => fn ($q) => $viewer->decides() ? $q->with('user.person')->oldest('id') : $q->where('user_id', $viewer->id)])->get()->sortBy(fn ($one) => $shown->search(fn ($other) => $other->is($one)))->values();
        $open = RecordQuestion::whereNull('settled_at');

        return view('livewire.records-office', [
            'questions' => new LengthAwarePaginator($shown, $found->count(), self::PAGE, $page),
            'people' => $this->people($shown),
            'decides' => $viewer->decides(),
            'counts' => array_filter([
                'open' => [__('Open'), (clone $open)->count()],
                'mine' => [__('With my answer'), (clone $open)->whereHas('answers', fn ($q) => $q->where('user_id', $viewer->id))->count()],
                'answered' => $viewer->decides() ? [__('To settle'), (clone $open)->whereHas('answers')->count()] : null,
                'settled' => [__('Settled'), RecordQuestion::whereNotNull('settled_at')->count()],
            ]),
        ])->title(__('Records office'));
    }
}
