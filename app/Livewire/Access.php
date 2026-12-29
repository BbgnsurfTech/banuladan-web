<?php

namespace App\Livewire;

use App\Enums\Role;
use App\Models\Custodian;
use App\Models\Person;
use App\Models\User;
use Livewire\Component;
use Livewire\WithPagination;

/** Administrators choose who does what, and which house each custodian looks after. */
class Access extends Component
{
    use WithPagination;

    public string $search = '';

    /** @var array<int, ?int> the head of a house, chosen for each custodian */
    public array $head = [];

    public function boot(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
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
        return view('livewire.access', [
            'users' => User::with('person', 'custodianOf.head')
                ->when(trim($this->search), fn ($q, $text) => $q->where(fn ($q) => $q->whereLike('name', "%$text%")->orWhereLike('email', "%$text%")))
                ->orderBy('name')->paginate(20),
            'roles' => ['member' => __('Member'), 'custodian' => __('Custodian'), 'elder' => __('Elder'), 'admin' => __('Administrator')],
        ])->title(__('Who does what'));
    }
}
