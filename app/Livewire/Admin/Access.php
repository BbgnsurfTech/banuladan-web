<?php

namespace App\Livewire\Admin;

use App\Enums\LivingStatus;
use App\Enums\Role;
use App\Models\Claim;
use App\Models\Custodian;
use App\Models\Invitation;
use App\Models\Person;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Session;
use Livewire\Component;
use Livewire\WithPagination;

/** Administrators choose who does what, and which house each custodian looks after. */
class Access extends Component
{
    use ForAdmins, WithPagination;

    private const PER_PAGE = [10, 20, 50, 100];

    public string $search = '';

    /** Cards or a table. Kept until the administrator signs out. */
    #[Session]
    public string $look = 'cards';

    #[Session]
    public int $many = 20;

    /** Which accounts to show, and the column they are sorted by. */
    public string $show = '';

    public string $duty = '';

    public string $sort = 'name';

    public bool $down = false;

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

    /** What else is open below a row of the table: the houses, or the name of the account. */
    #[Locked]
    public ?int $editing = null;

    #[Locked]
    public string $part = '';

    public string $called = '';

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
        $this->reset('name', 'editing', 'part');
        $this->resetErrorBag();
        $this->joining = $id;
    }

    public function edit(int $id, string $part): void
    {
        $this->startJoining(null);
        $this->editing = $id;
        $this->part = $part;
        $this->called = User::findOrFail($id)->name;
    }

    /** The name of the account, for example after a spelling mistake. The name in the family record stays as it is. */
    public function rename(): void
    {
        $user = User::findOrFail($this->editing);
        $this->called = trim($this->called);
        $this->validate(['called' => 'required|string|max:255']);
        $user->update(['name' => $this->called]);
        $this->startJoining(null);
        $this->done = __('Saved.');
    }

    public function sortBy(string $column): void
    {
        $this->down = $this->sort === $column && ! $this->down;
        $this->sort = $column;
        $this->resetPage();
    }

    /** For an account that was made without a name, or that got the wrong one. An administrator can also do this for themselves. */
    public function joinName(): void
    {
        $user = User::with('claim')->findOrFail($this->joining);
        abort_unless($user->isMember() || $user->waits(), 404);
        $this->validate(['name' => 'required|exists:people,id'], ['name.required' => __('First find this person in the family record.')]);
        $person = Person::findOrFail($this->name);
        if (User::where('person_id', $person->id)->whereKeyNot($user->id)->exists()) {
            throw ValidationException::withMessages(['name' => __('This person already has an account.')]);
        }
        if ($person->living_status === LivingStatus::Late) {
            throw ValidationException::withMessages(['name' => __('This person is recorded as late.')]);
        }
        if ($user->waits()) {
            Claim::admit($user->claim->id, $person, auth()->user(), 'name');
            $this->dispatch('requests-counted', count: auth()->user()->requestsWaiting());
            Invitation::where('person_id', $person->id)->delete();
            $this->startJoining(null);
            $this->done = __(':name can come in now.', ['name' => $user->name]);

            return;
        }
        DB::transaction(function () use ($user, $person) {
            $user->forceFill(['person_id' => $person->id])->save();
            // Nothing is left to decide or to open for this name.
            $user->claim()->where('status', 'waiting')->update(['status' => 'approved', 'decided_by_id' => auth()->id()]);
            Invitation::where('person_id', $person->id)->delete();
        });
        $this->startJoining(null);
        $this->done = __('The account is joined to :name.', ['name' => $person->displayName()]);
    }

    public function removeName(int $id): void
    {
        User::findOrFail($id)->forceFill(['person_id' => null])->save();
        $this->startJoining(null);
        $this->done = __('The account is no longer joined to a name.');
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
        $this->say($this->emailed ? __('The invitation was emailed. You can also send the message yourself.') : __('The invitation is ready. Now send the message to them.'));
    }

    public function cancelInvitation(int $id): void
    {
        Invitation::whereKey($id)->delete();
        $this->done = __('The invitation is cancelled. Its link no longer works.');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'show', 'duty', 'many'], true)) {
            $this->resetPage();
        }
    }

    public function showWaiting(): void
    {
        $this->reset('search', 'duty');
        $this->show = 'waiting';
        $this->resetPage();
    }

    public function setRole(int $id, string $role): void
    {
        $user = $this->someoneElse($id);
        $user->role = Role::from($role);
        $user->save();
        $this->done = __('Saved.');
    }

    public function addHouse(int $id): void
    {
        $user = User::where('role', Role::Custodian)->findOrFail($id);
        $person = Person::findOrFail($this->head[$id] ?? 0);
        Custodian::firstOrCreate(['user_id' => $user->id, 'head_person_id' => $person->id]);
        $this->head[$id] = null;
        $this->done = __('Saved.');
    }

    public function removeHouse(int $id): void
    {
        Custodian::findOrFail($id)->delete();
        $this->done = __('Saved.');
    }

    /** For someone who lost their phone and their recovery codes. */
    public function stopTwoStep(int $id): void
    {
        $user = $this->someoneElse($id);
        $user->stopTwoStep();
        $this->done = __(':name can now sign in with the password alone.', ['name' => $user->name]);
    }

    public function setAccess(int $id, bool $on): void
    {
        $user = $this->someoneElse($id);
        // Someone who asks to join is first matched to a name, so that nobody comes in unseen.
        abort_if($on && $user->waits(), 422);
        $user->forceFill(['approved_at' => $on ? now() : null])->save();
        $this->done = $on ? __(':name can come in now.', ['name' => $user->name]) : __(':name can no longer come in.', ['name' => $user->name]);
    }

    /** Nobody changes their own access, so there is always an administrator left. */
    private function someoneElse(int $id): User
    {
        abort_if($id === auth()->id(), 403);

        return User::findOrFail($id);
    }

    public function render()
    {
        $list = User::with('person', 'custodianOf.head', 'claim')
            ->when(trim($this->search), fn ($q, $text) => $q->where(fn ($q) => $q->whereLike('name', "%$text%")->orWhereLike('email', "%$text%")))
            ->when(Role::tryFrom($this->duty), fn ($q, $role) => $q->where('role', $role))
            ->when($this->show === 'waiting', fn ($q) => $q->waiting())
            ->when($this->show === 'members', fn ($q) => $q->whereNotNull('approved_at'))
            ->when($this->show === 'nameless', fn ($q) => $q->whereNotNull('approved_at')->whereNull('person_id'))
            ->when($this->show === 'off', fn ($q) => $q->whereNull('approved_at')->whereDoesntHave('claim', fn ($q) => $q->where('status', 'waiting')))
            ->orderBy(in_array($this->sort, ['name', 'role', 'approved_at'], true) ? $this->sort : 'name', $this->down ? 'desc' : 'asc')->orderBy('name')->orderBy('id');
        $many = in_array($this->many, self::PER_PAGE, true) ? $this->many : 20;
        $users = $list->paginate($many);
        // The last account on this page may just have moved out of the filter.
        if ($users->isEmpty() && ! $users->onFirstPage()) {
            $this->setPage($users->lastPage());
            $users = $list->paginate($many, page: $users->lastPage());
        }

        return view('livewire.admin.access', [
            'invitations' => Invitation::with('person', 'head')->where('expires_at', '>', now())->latest('id')->limit(50)->get(),
            'users' => $users,
            'waiting' => User::waiting()->count(),
            'sizes' => array_combine(self::PER_PAGE, self::PER_PAGE),
            'roles' => ['member' => __('Member'), 'custodian' => __('Custodian'), 'elder' => __('Elder'), 'admin' => __('Administrator')],
        ])->title(__('Access and custodians'));
    }
}
