<?php

namespace App\Livewire\Admin;

use App\Models\Device;
use App\Notifications\FamilyMail;
use App\Support\Push;
use App\Support\Weekly;
use Livewire\Component;

class Notifications extends Component
{
    use ForAdmins;

    /** @var array<string, bool> */
    public array $events = [];

    /** @var string[] */
    public array $roles = [];

    public bool $weekly = true;

    public string $weekly_day = '5';

    public string $weekly_hourly = '';

    public bool $push = true;

    public string $quiet_from = '';

    public string $quiet_to = '';

    public string $problem = '';

    private const EVENTS = ['join', 'suggestion', 'decision', 'market', 'guidance', 'backup_failed', 'update'];

    public function mount(): void
    {
        foreach (self::EVENTS as $event) {
            $this->events[$event] = (bool) config("family.notify.$event");
        }
        $this->roles = config('family.notify.join_roles');
        $this->fill(['push' => (bool) config('family.push'), 'quiet_from' => (string) config('family.push_quiet_from'), 'quiet_to' => (string) config('family.push_quiet_to'), 'weekly' => (bool) config('family.weekly'), 'weekly_day' => (string) config('family.weekly_day'), 'weekly_hourly' => (string) config('family.weekly_hourly')]);
    }

    public function save(): void
    {
        $this->validate(['events.*' => 'boolean', 'roles' => ($this->events['join'] ?? false) ? 'required|array' : 'array', 'roles.*' => 'in:custodian,elder,admin',
            'push' => 'boolean', 'quiet_from' => 'required|integer|between:0,23', 'quiet_to' => 'required|integer|between:0,23', 'weekly' => 'boolean', 'weekly_day' => 'required|integer|between:0,6', 'weekly_hourly' => 'required|integer|between:4,1000']);
        $values = ['family.notify.join_roles' => array_values($this->roles), 'family.push' => $this->push, 'family.push_quiet_from' => (int) $this->quiet_from, 'family.push_quiet_to' => (int) $this->quiet_to, 'family.weekly' => $this->weekly, 'family.weekly_day' => (int) $this->weekly_day, 'family.weekly_hourly' => (int) $this->weekly_hourly];
        foreach (self::EVENTS as $event) {
            $values["family.notify.$event"] = (bool) ($this->events[$event] ?? false);
        }
        $this->keep($values);
    }

    /** The last seven days, to the administrator alone. It does not count as their email of this week. */
    public function tryWeekly(): void
    {
        if (! $news = Weekly::for(auth()->user(), now()->subWeek())) {
            $this->done = __('Nothing is new in the last seven days, so there is no email to send.');
        } elseif (FamilyMail::deliver(auth()->user(), $news)) {
            $this->done = __('Sent to :email.', ['email' => auth()->user()->email]);
        } else {
            $this->problem = __('The email could not be sent. Look at the page Email.');
        }
    }

    public function render()
    {
        return view('livewire.admin.notifications', ['readers' => Device::distinct()->count('user_id'), 'trouble' => Push::lastTrouble()])->title(__('Notifications'));
    }
}
