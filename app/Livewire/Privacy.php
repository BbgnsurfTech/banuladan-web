<?php

namespace App\Livewire;

use App\Livewire\Concerns\SlowsDown;
use App\Livewire\Concerns\Tells;
use App\Models\Person;
use App\Models\PrivacyRequest;
use App\Support\Assistant;
use App\Support\Paystack;
use Livewire\Component;

/** Open to everybody: what is kept about people, and a way to ask for something to be hidden or taken out. */
class Privacy extends Component
{
    use SlowsDown, Tells;

    public string $wish = '';

    public ?int $record = null;

    public string $about = '';

    public string $note = '';

    public string $name = '';

    public string $email = '';

    public function mount(): void
    {
        $this->record = $this->member() ? auth()->user()->person_id : null;
        // From someone's page in the record.
        if ($this->member() && $number = request()->integer('record')) {
            $this->record = Person::visibleTo(auth()->user())->where('record_no', $number)->value('id') ?? $this->record;
        }
    }

    private function member(): bool
    {
        return (bool) auth()->user()?->isMember();
    }

    public function send(): void
    {
        $user = auth()->user();
        $this->email = mb_strtolower(trim($this->email));
        $data = $this->validate([
            'wish' => 'required|in:'.implode(',', array_keys(PrivacyRequest::wishes())),
            'note' => 'nullable|string|max:2000',
        ] + ($this->member() ? [] : ['about' => 'required|string|max:255']) + ($user ? [] : ['name' => 'required|string|max:255', 'email' => 'required|email|max:255']));
        $this->slowDown('privacy', 5, 'wish');

        $person = $this->member() && $this->record ? Person::visibleTo($user)->findOrFail($this->record) : null;
        PrivacyRequest::create([
            'user_id' => $user?->id, 'person_id' => $person?->id, 'locale' => app()->getLocale(),
            'name' => $user->name ?? trim($data['name']), 'email' => $user->email ?? $data['email'],
            'wish' => $data['wish'], 'note' => trim((string) $data['note']) ?: null, 'about' => $data['about'] ?? null,
        ])->tell();

        $this->reset('wish', 'about', 'note', 'name', 'email');
        $this->say(__('Your request is sent. The answer comes by email within :days days.', ['days' => config('family.privacy_days')]));
    }

    public function render()
    {
        return view('livewire.privacy', [
            'member' => $this->member(),
            'wishes' => PrivacyRequest::wishes(),
            'ai' => Assistant::ready(),
            'pays' => Paystack::ready(),
            'mine' => auth()->check() ? PrivacyRequest::where('user_id', auth()->id())->with('person')->latest('id')->get() : collect(),
        ])->title(__('Your privacy'));
    }
}
