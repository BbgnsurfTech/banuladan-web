<?php

namespace App\Livewire;

use App\Livewire\Concerns\SlowsDown;
use App\Livewire\Concerns\Tells;
use Livewire\Component;

/** What someone sees until a custodian has confirmed who they are. */
class Waiting extends Component
{
    use SlowsDown, Tells;

    public string $full_name = '';

    public string $parents = '';

    public string $grandparents = '';

    public string $note = '';

    public bool $sent = false;

    public function mount()
    {
        if (auth()->user()->isMember()) {
            return $this->redirectRoute('people');
        }
        $claim = auth()->user()->claim;
        $this->fill(array_map(fn ($v) => $v ?? '', $claim?->only('full_name', 'parents', 'grandparents', 'note') ?? []));
    }

    public function again(): void
    {
        $data = $this->validate([
            'full_name' => 'required|string|max:255',
            'parents' => 'required|string|max:255',
            'grandparents' => 'nullable|string|max:255',
            'note' => 'nullable|string|max:1000',
        ]);
        $claim = auth()->user()->claim;
        abort_unless($claim?->status === 'refused', 403);
        $this->slowDown('join', 10, 'full_name');
        $claim->update([...$data, 'status' => 'waiting', 'answer' => null]);
        Join::tellDeciders();
        $this->say(__('Your request is sent. A custodian will look at it.'));
    }

    public function confirmEmail(): void
    {
        $this->slowDown('confirm', 5, 'email');
        rescue(fn () => auth()->user()->sendEmailVerificationNotification());
        $this->sent = true;
        $this->say(__('Sent. Please look in your spam folder too.'));
    }

    public function render()
    {
        return view('livewire.waiting', ['claim' => auth()->user()->claim()->first()])->title(__('Waiting for a custodian'));
    }
}
