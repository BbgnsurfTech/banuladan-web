<?php

namespace App\Livewire;

use App\Enums\Role;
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
    use SlowsDown, Tells;

    #[Locked]
    public Person $person;

    public string $kind = 'name';

    public string $name = '';

    public string $sex = '';

    public string $role = 'mother';

    /** Someone already in the record, instead of a new name. */
    public ?int $other = null;

    public ?int $wrong = null;

    public string $note = '';

    public bool $sent = false;

    public function mount(): void
    {
        abort_if($this->person->concealed(), 404);
    }

    public function send(): void
    {
        $adds = in_array($this->kind, ['child', 'parent', 'spouse'], true);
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
        if ($this->sex && ($this->kind === 'sex' || (in_array($this->kind, ['child', 'spouse'], true) && ! $this->other))) {
            $details['sex'] = $this->sex;
        }
        if ($this->kind === 'parent') {
            $details['role'] = $this->role;
        }

        ChangeRequest::create(['person_id' => $this->person->id, 'user_id' => auth()->id(), 'kind' => $this->kind, 'details' => $details, 'note' => $this->note ?: null]);
        $this->tellCustodians();
        $this->reset('name', 'sex', 'other', 'wrong', 'note');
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
