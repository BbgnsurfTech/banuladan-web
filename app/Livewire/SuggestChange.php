<?php

namespace App\Livewire;

use App\Enums\Role;
use App\Livewire\Concerns\KeepsDraft;
use App\Livewire\Concerns\SlowsDown;
use App\Livewire\Concerns\Tells;
use App\Models\ChangeRequest;
use App\Models\Person;
use App\Models\User;
use App\Notifications\FamilyMail;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class SuggestChange extends Component
{
    use KeepsDraft, SlowsDown, Tells;

    /** The most people in one suggestion. */
    public const LINES = 20;

    #[Locked]
    public Person $person;

    public string $kind = 'name';

    public string $name = '';

    public string $sex = '';

    public string $role = 'mother';

    /** Someone already in the record, instead of a new name. */
    public ?int $other = null;

    /**
     * The children, husbands or wives that are missing, each on its own line of the form.
     *
     * @var array<string, array{name: string, sex: string, other: ?int, known: bool}>
     */
    public array $people = [];

    public ?int $wrong = null;

    public string $note = '';

    public bool $sent = false;

    public function mount(): void
    {
        abort_if($this->person->concealed(), 404);
        $this->startLines();
        $this->openDraft();
    }

    /** What was written stays, so that choosing the wrong line in the list costs nothing. */
    public function updatedKind(): void
    {
        $this->resetValidation();
    }

    protected function draftForm(): ?string
    {
        return 'suggest-'.$this->person->id;
    }

    protected function draftData(): ?array
    {
        $data = $this->only('kind', 'name', 'sex', 'role', 'other', 'people', 'wrong', 'note');
        $written = array_filter([trim($this->name), $this->sex, $this->other, $this->wrong, trim($this->note)])
            || array_filter($this->people, fn ($one) => trim((string) ($one['name'] ?? '')) !== '' || ($one['sex'] ?? '') || ($one['other'] ?? null));

        return $written ? $data : null;
    }

    protected function useDraft(array $data): void
    {
        $people = [];
        foreach (array_slice($data['people'] ?? [], 0, self::LINES, true) as $line => $one) {
            $people[$line] = ['name' => (string) ($one['name'] ?? ''), 'sex' => (string) ($one['sex'] ?? ''), 'other' => $one['other'] ?? null, 'known' => (bool) ($one['known'] ?? false)];
        }
        $this->fill([...collect($data)->only('kind', 'name', 'sex', 'role', 'other', 'wrong', 'note')->all(), 'people' => $people ?: $this->people]);
    }

    protected function startOver(): void
    {
        $this->reset('name', 'sex', 'other', 'wrong', 'note');
        $this->startLines();
    }

    protected function afterDraft()
    {
        $this->sayNext($this->keptWords());

        return $this->redirectRoute('people.show', $this->person, navigate: true);
    }

    private function startLines(): void
    {
        $this->people = [];
        $this->addLine();
    }

    public function addLine(): void
    {
        if (count($this->people) < self::LINES) {
            $this->people['p'.bin2hex(random_bytes(4))] = ['name' => '', 'sex' => '', 'other' => null, 'known' => false];
        }
    }

    public function removeLine(string $line): void
    {
        unset($this->people[$line]);
        if (! $this->people) {
            $this->addLine();
        }
        $this->resetValidation();
    }

    /** Between writing a new name and looking for someone in the record. */
    public function switchLine(string $line): void
    {
        if (isset($this->people[$line])) {
            $this->people[$line]['known'] = ! $this->people[$line]['known'];
            $this->resetValidation();
        }
    }

    public function send(): void
    {
        if (in_array($this->kind, ['child', 'spouse'], true)) {
            $this->sendPeople();

            return;
        }
        $adds = $this->kind === 'parent';
        $this->name = trim($this->name);
        $this->validate([
            'kind' => ['required', Rule::in(ChangeRequest::KINDS)],
            'name' => [Rule::requiredIf(in_array($this->kind, ['name', 'other_name'], true) || ($adds && ! $this->other)), 'string', 'max:255'],
            'sex' => [Rule::requiredIf($this->kind === 'sex'), 'nullable', 'in:m,f'],
            'role' => 'in:father,mother',
            'other' => 'nullable|exists:people,id',
            'wrong' => [Rule::requiredIf($this->kind === 'unlink'), 'nullable', 'exists:people,id'],
            'note' => [Rule::requiredIf($this->kind === 'other'), 'nullable', 'string', 'max:1000'],
        ]);
        $this->slowDown('suggest-'.auth()->id(), 60, 'note');

        $details = match (true) {
            $adds && $this->other !== null => ['person_id' => $this->other],
            $adds, in_array($this->kind, ['name', 'other_name'], true) => ['name' => $this->name],
            $this->kind === 'unlink' => ['person_id' => $this->wrong],
            default => [],
        };
        if ($this->sex && $this->kind === 'sex') {
            $details['sex'] = $this->sex;
        }
        if ($this->kind === 'parent') {
            $details['role'] = $this->role;
        }

        $this->keep($details);
    }

    /** All the names go as one suggestion. Lines that were left empty do not count. */
    private function sendPeople(): void
    {
        $people = [];
        foreach (array_slice($this->people, 0, self::LINES, true) as $line => $one) {
            $one = ['name' => trim((string) ($one['name'] ?? '')), 'sex' => $one['sex'] ?? '', 'other' => $one['other'] ?? null, 'known' => (bool) ($one['known'] ?? false)];
            if ($one['known'] ? $one['other'] || $one['name'] !== '' : $one['name'] !== '' || $one['sex']) {
                $people[$line] = $one;
            }
        }
        $this->people = $people ?: array_slice($this->people, 0, 1, true);
        $rules = ['note' => 'nullable|string|max:1000'];
        $names = [];
        foreach ($this->people as $line => $one) {
            $rules["people.$line.name"] = [Rule::requiredIf(! $one['known']), 'nullable', 'string', 'max:255'];
            $rules["people.$line.sex"] = 'nullable|in:m,f';
            $rules["people.$line.other"] = [Rule::requiredIf($one['known']), 'nullable', 'integer', 'distinct', 'exists:people,id'];
            $names += ["people.$line.name" => __('name'), "people.$line.sex" => __('Male or female'), "people.$line.other" => __('name')];
        }
        $this->validate($rules, [], $names);
        $this->slowDown('suggest-'.auth()->id(), 60, 'note');

        $added = array_values(array_map(fn (array $one) => $one['known'] ? ['person_id' => (int) $one['other']] : array_filter(['name' => $one['name'], 'sex' => $one['sex']]), $this->people));
        $this->keep(count($added) > 1 ? ['people' => $added] : $added[0]);
    }

    private function keep(array $details): void
    {
        ChangeRequest::create(['person_id' => $this->person->id, 'user_id' => auth()->id(), 'kind' => $this->kind, 'details' => $details, 'note' => $this->note ?: null]);
        $this->tellCustodians();
        $this->forgetDraft();
        $this->startOver();
        $this->sent = true;
        $this->say(__('Thank you. Your suggestion was sent. You can follow it on your page.'));
    }

    /** Goes to the custodians of this house. If nobody looks after it yet, to the administrators. */
    private function tellCustodians(): void
    {
        if (! config('family.notify.suggestion')) {
            return;
        }
        $custodians = User::whereNotNull('approved_at')->where('role', Role::Custodian)->get()->filter(fn (User $user) => $user->caresFor($this->person));
        $to = $custodians->isNotEmpty() ? $custodians : User::whereNotNull('approved_at')->where('role', Role::Admin)->get();

        FamilyMail::deliver($to->reject(fn (User $user) => $user->is(auth()->user())), fn () => [
            'subject' => __('A correction to look at'),
            'lines' => [__('A relative suggested a correction in the family record.')],
            'button' => __('Open the requests'),
            'url' => route('requests'),
        ]);
    }

    public function render()
    {
        return view('livewire.suggest-change', [
            'relatives' => $this->person->parents->concat($this->person->spouses())->concat($this->person->children),
        ])->title(__('Suggest a correction'));
    }
}
