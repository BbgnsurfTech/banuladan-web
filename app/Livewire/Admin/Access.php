<?php

namespace App\Livewire\Admin;

use App\Enums\LivingStatus;
use App\Enums\Role;
use App\Models\Custodian;
use App\Models\Invitation;
use App\Models\Person;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

/** Administrators choose who does what, and which house each custodian looks after. */
class Access extends Component
{
    use ForAdmins, WithPagination;

    public string $search = '';

    /** @var array<int, ?int> the head of a house, chosen for each custodian */
    public array $head = [];

    /** The person to invite, their address, their task and the house they will look after. */
    public ?int $guest = null;

    public string $email = '';

    public string $task = 'custodian';

    public ?int $house = null;

    public string $link = '';

    /** @var array<string, string> the message with the link, in each language */
    public array $messages = [];

    public bool $emailed = false;

    /** The account that is being joined to a name, and the name. */
    public ?int $joining = null;

    public ?int $name = null;

    /** My page sends an administrator here to join their own account. */
    public function mount(): void
    {
        if ($user = User::find((int) request()->query('join'))) {
            $this->search = $user->email;
            $this->startJoining($user->id);
        }
    }

    public function startJoining(?int $id): void
    {
        $this->reset('name');
        $this->resetErrorBag();
        $this->joining = $id;
    }

    /** For an account that was made without a name, or that got the wrong one. An administrator can also do this for themselves. */
    public function joinName(): void
    {
        $user = User::whereNotNull('approved_at')->findOrFail($this->joining);
        $this->validate(['name' => 'required|exists:people,id'], ['name.required' => __('First find this person in the family record.')]);
        $person = Person::findOrFail($this->name);
        if (User::where('person_id', $person->id)->whereKeyNot($user->id)->exists()) {
            throw ValidationException::withMessages(['name' => __('This person already has an account.')]);
        }
        if ($person->living_status === LivingStatus::Late) {
            throw ValidationException::withMessages(['name' => __('This person is recorded as late.')]);
        }
        DB::transaction(function () use ($user, $person) {
            $user->forceFill(['person_id' => $person->id])->save();
            // Nothing is left to decide or to open for this name.
            $user->claim()->where('status', 'waiting')->update(['status' => 'approved', 'decided_by_id' => auth()->id()]);
            Invitation::where('person_id', $person->id)->delete();
        });
        $this->startJoining(null);
    }

    public function removeName(int $id): void
    {
        User::findOrFail($id)->forceFill(['person_id' => null])->save();
        $this->startJoining(null);
    }

    /** Someone who has no account yet can be given a task at once. It starts when they open the link. */
    public function invite(): void
    {
        $this->email = mb_strtolower(trim($this->email));
        $this->validate(['guest' => 'required|exists:people,id', 'email' => 'nullable|email|max:255|unique:users,email', 'task' => 'required|in:member,custodian,elder', 'house' => 'nullable|exists:people,id']);
        $person = Person::findOrFail($this->guest);
        if (User::where('person_id', $person->id)->exists()) {
            throw ValidationException::withMessages(['guest' => __('This person already has an account. Find them in the list below and choose their task there.')]);
        }
        if ($person->living_status === LivingStatus::Late) {
            throw ValidationException::withMessages(['guest' => __('This person is recorded as late.')]);
        }
        if ($this->task === 'custodian' && ! $this->house) {
            throw ValidationException::withMessages(['house' => __('Choose the house that this custodian looks after.')]);
        }
        $head = $this->task === 'custodian' ? Person::findOrFail($this->house) : null;
        $this->link = Invitation::issue($person, auth()->user(), $this->email ?: null, Role::from($this->task), $head?->id);
        $this->messages = Invitation::messages($this->link, $person, Role::from($this->task), $head);
        $this->emailed = $this->email !== '' && Invitation::send($this->email, $this->link);
        $this->reset('guest', 'email', 'house');
    }

    public function cancelInvitation(int $id): void
    {
        Invitation::whereKey($id)->delete();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function setRole(int $id, string $role): void
    {
        $user = $this->someoneElse($id);
        $user->role = Role::from($role);
        $user->save();
    }

    public function addHouse(int $id): void
    {
        $user = User::where('role', Role::Custodian)->findOrFail($id);
        $person = Person::findOrFail($this->head[$id] ?? 0);
        Custodian::firstOrCreate(['user_id' => $user->id, 'head_person_id' => $person->id]);
        $this->head[$id] = null;
    }

    public function removeHouse(int $id): void
    {
        Custodian::findOrFail($id)->delete();
    }

    public function setAccess(int $id, bool $on): void
    {
        $this->someoneElse($id)->forceFill(['approved_at' => $on ? now() : null])->save();
    }

    /** Nobody changes their own access, so there is always an administrator left. */
    private function someoneElse(int $id): User
    {
        abort_if($id === auth()->id(), 403);

        return User::findOrFail($id);
    }

    public function render()
    {
        return view('livewire.admin.access', [
            'invitations' => Invitation::with('person', 'head')->where('expires_at', '>', now())->latest('id')->limit(50)->get(),
            'users' => User::with('person', 'custodianOf.head')
                ->when(trim($this->search), fn ($q, $text) => $q->where(fn ($q) => $q->whereLike('name', "%$text%")->orWhereLike('email', "%$text%")))
                ->orderBy('name')->paginate(20),
            'roles' => ['member' => __('Member'), 'custodian' => __('Custodian'), 'elder' => __('Elder'), 'admin' => __('Administrator')],
        ])->title(__('Access and custodians'));
    }
}
