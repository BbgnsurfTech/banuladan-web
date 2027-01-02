<?php

namespace App\Livewire;

use App\Enums\LivingStatus;
use App\Livewire\Concerns\Tells;
use App\Models\Draft;
use App\Models\Invitation;
use App\Models\Person;
use App\Models\Recording;
use App\Models\Talent;
use App\Models\User;
use App\Support\Kinship;
use App\Support\Pictures;
use App\Support\Removal;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ShowPerson extends Component
{
    use Tells;

    #[Locked]
    public Person $person;

    public string $email = '';

    public string $link = '';

    /** @var array<string, string> the message with the link, in each language */
    public array $messages = [];

    public bool $emailed = false;

    /** Makes a link that opens an account for this person. It can be emailed, or copied into a message. */
    public function invite(): void
    {
        abort_unless($this->canInvite(), 403);
        $this->email = mb_strtolower(trim($this->email));
        $this->validate(['email' => 'nullable|email|max:255|unique:users,email']);
        $this->link = Invitation::issue($this->person, auth()->user(), $this->email ?: null);
        $this->messages = Invitation::messages($this->link, $this->person);
        $this->emailed = $this->email !== '' && Invitation::send($this->email, $this->link);
        $this->say($this->emailed ? __('The invitation was emailed. You can also send the message yourself.') : __('The invitation is ready. Now send the message to them.'));
    }

    public function setHidden(bool $hidden): void
    {
        abort_unless(auth()->user()->caresFor($this->person), 403);
        $this->person->update(['name_hidden' => $hidden]);
        $this->say($hidden ? __('The name is hidden from other members.') : __('Members can see the name again.'));
    }

    /** For a picture that does not belong on a family site. Only those who can see it can take it away. */
    public function removePicture(): void
    {
        abort_unless(auth()->user()->caresFor($this->person) && app(Pictures::class)->of($this->person), 403);
        Pictures::remove($this->person->user);
        app()->forgetInstance(Pictures::class);
        $this->say(__('The picture is removed.'));
    }

    /** For something that does not belong on a family site. */
    public function removeTalent(int $id): void
    {
        abort_unless(auth()->user()->caresFor($this->person) && $this->person->user, 403);
        Talent::seenBy(auth()->user())->where('user_id', $this->person->user->id)->findOrFail($id)->delete();
        $this->say(__('Removed.'));
    }

    /** For someone who was added by mistake. It can be undone under Administration, Removed people. */
    public function remove()
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $name = $this->person->displayName();
        Removal::remove($this->person);
        $this->sayNext(__(':name is removed. You can put them back here.', ['name' => $name]));

        return $this->redirectRoute('admin.removed', navigate: true);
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
        $through = config('family.through') && ! $concealed ? $kinship->through($this->person->id) : null;
        $other = $viewer->person_id && $viewer->person_id !== $this->person->id;

        return view('livewire.show-person', [
            'spouses' => $this->person->spouses(),
            'concealed' => $concealed,
            'through' => $through,
            'who' => $through && $through['by'] !== 'father' ? Person::find($through['who']) : null,
            'outside' => $through ? $this->person->parents->find($kinship->fatherOutside($this->person->id)) : null,
            'relation' => $other ? $kinship->term($viewer->person_id, $this->person->id) : null,
            'details' => $concealed ? [] : ($this->person->user?->profile?->seenBy($viewer) ?? []),
            'picture' => app(Pictures::class)->of($this->person, Pictures::LARGE),
            'shops' => config('family.market') && ! $concealed && $this->person->user ? $this->person->user->shops()->shown()->latest('id')->get() : collect(),
            'voices' => config('family.voices') && ! $concealed ? Recording::query()->heardBy($viewer)->where('person_id', $this->person->id)->latest('id')->get() : collect(),
            'employment' => $concealed ? null : $this->person->user?->profile?->employmentFor($viewer),
            'talents' => config('family.directory') && ! $concealed && $this->person->user ? Talent::seenBy($viewer)->where('user_id', $this->person->user->id)->inOrder()->get()->groupBy('kind') : collect(),
            'cares' => $viewer->caresFor($this->person),
            'draft' => ! $concealed && Draft::where('user_id', $viewer->id)->where('form', 'suggest-'.$this->person->id)->exists(),
            'hindrances' => $viewer->isAdmin() ? Removal::hindrances($this->person) : null,
            'canInvite' => $this->canInvite(),
        ])->title($this->person->displayName());
    }
}
