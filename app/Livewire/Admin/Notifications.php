<?php

namespace App\Livewire\Admin;

use Livewire\Component;

class Notifications extends Component
{
    use ForAdmins;

    /** @var array<string, bool> */
    public array $events = [];

    /** @var string[] */
    public array $roles = [];

    private const EVENTS = ['join', 'suggestion', 'decision', 'market', 'backup_failed', 'update'];

    public function mount(): void
    {
        foreach (self::EVENTS as $event) {
            $this->events[$event] = (bool) config("family.notify.$event");
        }
        $this->roles = config('family.notify.join_roles');
    }

    public function save(): void
    {
        $this->validate(['events.*' => 'boolean', 'roles' => ($this->events['join'] ?? false) ? 'required|array' : 'array', 'roles.*' => 'in:custodian,elder,admin']);
        $values = ['family.notify.join_roles' => array_values($this->roles)];
        foreach (self::EVENTS as $event) {
            $values["family.notify.$event"] = (bool) ($this->events[$event] ?? false);
        }
        $this->keep($values);
    }

    public function render()
    {
        return view('livewire.admin.notifications')->title(__('Notifications'));
    }
}
