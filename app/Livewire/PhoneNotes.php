<?php

namespace App\Livewire;

use App\Enums\Note;
use App\Livewire\Concerns\SlowsDown;
use App\Livewire\Concerns\Tells;
use App\Models\Device;
use App\Support\Push;
use Livewire\Component;

/** The part of My page where a member switches notifications on for this phone, and chooses what they are about. */
class PhoneNotes extends Component
{
    use SlowsDown, Tells;

    /** @var array<string, bool> the kinds by name, and whether the member wants them */
    public array $kinds = [];

    public function mount(): void
    {
        foreach (Note::for(auth()->user()) as $kind) {
            $this->kinds[$kind->value] = auth()->user()->wantsNote($kind);
        }
    }

    public function updatedKinds(): void
    {
        $user = auth()->user();
        $off = $user->notes_off ?? [];
        foreach (Note::for($user) as $kind) {
            $off = ($this->kinds[$kind->value] ?? true) ? array_diff($off, [$kind->value]) : [...$off, $kind->value];
        }
        $user->forceFill(['notes_off' => array_values(array_unique($off)) ?: null])->save();
    }

    public function test(): void
    {
        abort_unless(Push::on() && $device = Device::here(auth()->user()), 404);
        $this->slowDown('phone-test-'.auth()->id(), 10, 'test');
        Push::test($device) ? $this->say(__('Sent. It should appear on this phone in a moment.')) : $this->say(__('The notification could not be sent. Switch notifications off and on again on this phone.'), false);
    }

    public function stop(): void
    {
        Device::here(auth()->user())?->delete();
        $this->say(__('This phone gets no notifications any more.'));
    }

    /** Also for a phone that was lost or given away. */
    public function stopAll(): void
    {
        Device::where('user_id', auth()->id())->get()->each->delete();
        $this->say(__('None of your phones gets notifications any more.'));
    }

    public function render()
    {
        $here = Device::here(auth()->user());

        return view('livewire.phone-notes', ['here' => (bool) $here, 'others' => Device::where('user_id', auth()->id())->when($here, fn ($q) => $q->whereKeyNot($here->id))->count(), 'choices' => Note::for(auth()->user())]);
    }
}
