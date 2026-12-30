<?php

namespace App\Livewire;

use App\Enums\LivingStatus;
use App\Models\Invitation;
use App\Models\Person;
use App\Models\User;
use App\Notifications\FamilyMail;
use App\Support\Kinship;
use Illuminate\Support\Facades\Notification;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ShowPerson extends Component
{
    #[Locked]
    public Person $person;

    public string $email = '';

    public string $link = '';

    public bool $emailed = false;

    /** Makes a link that opens an account for this person. It can be emailed, or copied into a message. */
    public function invite(): void
    {
        abort_unless($this->canInvite(), 403);
        $this->email = mb_strtolower(trim($this->email));
        $this->validate(['email' => 'nullable|email|max:255|unique:users,email']);
        $this->link = Invitation::issue($this->person, auth()->user(), $this->email ?: null);
        $link = $this->link;

        $this->emailed = $this->email !== '' && FamilyMail::deliver(Notification::route('mail', $this->email), fn () => [
            'subject' => __('You are invited to join :family', ['family' => config('family.name')]),
            'lines' => [__('A custodian of the :family family invites you to open your account.', ['family' => config('family.name')]), __('The link works once, for 14 days. Please do not share it.')],
            'button' => __('Open my account'),
            'url' => $link,
        ]);
    }

    public function setHidden(bool $hidden): void
    {
        abort_unless(auth()->user()->caresFor($this->person), 403);
        $this->person->update(['name_hidden' => $hidden]);
    }

    private function canInvite(): bool
    {
        return auth()->user()->caresFor($this->person) && $this->person->living_status !== LivingStatus::Late
            && ! User::where('person_id', $this->person->id)->exists();
    }

    public function render(Kinship $kinship)
    {
        $this->person->load('parents.parents', 'children', 'names', 'citations.source', 'possibleDuplicateOf', 'user.profile.user');
        $viewer = auth()->user();
        $concealed = $this->person->concealed();
        $other = $viewer->person_id && $viewer->person_id !== $this->person->id;

        return view('livewire.show-person', [
            'spouses' => $this->person->spouses(),
            'concealed' => $concealed,
            'relation' => $other ? $kinship->term($viewer->person_id, $this->person->id) : null,
            'details' => $concealed ? [] : ($this->person->user?->profile?->seenBy($viewer) ?? []),
            'cares' => $viewer->caresFor($this->person),
            'canInvite' => $this->canInvite(),
        ])->title($this->person->displayName());
    }
}
