<?php

namespace App\Livewire;

use App\Enums\Note;
use App\Enums\Role;
use App\Livewire\Concerns\Tells;
use App\Models\ChangeRequest;
use App\Models\Claim;
use App\Models\Person;
use App\Models\PrivacyRequest;
use App\Models\User;
use App\Notifications\FamilyMail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Session;
use Livewire\Component;

/** Where custodians, elders and administrators decide who joins and what changes. */
class Requests extends Component
{
    use Tells;

    /** Whose requests show: "chosen" a name, a "confirmed" or "unconfirmed" email, or everyone. Kept until the person signs out. */
    #[Session]
    public string $email = '';

    /** @var array<int, ?int> the record chosen for each person who asks to join */
    public array $record = [];

    /** @var array<int, string[]> the names to add from a suggestion with several, as places in ChangeRequest::added() */
    public array $take = [];

    /** @var array<int, ?int> the record chosen for a privacy request without one */
    public array $who = [];

    /** @var array<string, string> reasons, by "claim-1" or "change-1" */
    public array $answer = [];

    public function boot(): void
    {
        abort_unless(auth()->user()?->decides(), 403);
    }

    /** A link to one request shows it whatever was chosen before. */
    public function mount(): void
    {
        if (request()->boolean('all')) {
            $this->email = '';
        }
    }

    public function admit(int $id): void
    {
        $field = 'claim-'.$id;
        $person = Person::find($this->record[$id] ?? null);

        if (! $person) {
            throw ValidationException::withMessages([$field => __('First find this person in the family record.')]);
        }
        if (! auth()->user()->caresFor($person)) {
            throw ValidationException::withMessages([$field => __('Another custodian looks after this house. They or an elder can confirm it.')]);
        }

        Claim::admit($id, $person, auth()->user(), $field);
        $this->say(__(':name can come in now.', ['name' => $person->displayName()]));
    }

    /** One yes to what they chose themselves. $choice is what stood on the page. */
    public function admitChosen(int $id, string $choice): void
    {
        $person = Claim::admitAsChosen($id, $choice, auth()->user(), 'claim-'.$id);
        $this->say(__(':name can come in now.', ['name' => $person->displayName()]));
    }

    /** Writes to those who were already waiting. A few at a time, because mail servers only take so many in an hour. */
    public function askToChoose(): void
    {
        abort_unless(auth()->user()->isAdmin() && config('family.choosing'), 403);
        $until = now()->addSeconds(20);
        $sent = 0;
        foreach ($this->toAsk()->with('user')->oldest('id')->limit(40)->get() as $claim) {
            if (now()->gt($until) || ! FamilyMail::deliver($claim->user, fn () => [
                'subject' => __('Find your name in the family tree'),
                'lines' => [__('You asked to join. You can now look for your name in the family tree yourself, so that a custodian can let you in sooner.'), __('If your name is not there yet, choose your father, mother or a grandparent.')],
                'button' => __('Look for my name'),
                'url' => route('waiting'),
            ])) {
                break;
            }
            $claim->update(['asked_at' => now()]);
            $sent++;
        }
        $left = $this->toAsk()->count();
        $this->say(match (true) {
            ! $sent => __('The email could not be sent. Look at Administration, Email.'),
            $left > 0 => __('Emails sent: :sent. Still to write to: :left. Press again in an hour.', ['sent' => $sent, 'left' => $left]),
            default => __('Emails sent: :sent.', ['sent' => $sent]),
        }, $sent > 0);
    }

    /** Those who could choose a name but have not, and do not know that they can. */
    private function toAsk(): Builder
    {
        return Claim::where('status', 'waiting')->whereNull('person_id')->whereNull('asked_at')->whereHas('user', fn (Builder $user) => $user->whereNotNull('email_verified_at'));
    }

    public function refuse(int $id): void
    {
        $answer = $this->reason('claim-'.$id);
        $claim = Claim::where('status', 'waiting')->findOrFail($id);
        $claim->update(['status' => 'refused', 'answer' => $answer, 'decided_by_id' => auth()->id()]);

        FamilyMail::deliver($claim->user, fn () => [
            'subject' => __('We could not confirm you yet'),
            'lines' => [__('A custodian could not confirm who you are yet. They wrote:')],
            'quote' => $answer,
            'button' => __('Open the page'),
            'url' => route('waiting'),
        ]);
        $this->say(__('Your answer is saved. :name can read it.', ['name' => $claim->full_name]));
    }

    public function approve(int $id): void
    {
        $change = $this->change($id);

        try {
            $all = array_keys($change->added());
            $change->approve(auth()->user(), $this->several($change) && isset($this->take[$id]) ? array_diff($all, array_map(intval(...), (array) $this->take[$id])) : []);
        } catch (ValidationException $problem) {
            throw ValidationException::withMessages(['change-'.$id => $problem->getMessage()]);
        }
        $this->tell($change, null);
        $this->say($change->kind === 'other' ? __('This correction is settled.') : __('The record is changed.'));
    }

    public function decline(int $id): void
    {
        $change = $this->change($id);
        $answer = $this->reason('change-'.$id);
        $change->update(['status' => 'refused', 'answer' => $answer, 'decided_by_id' => auth()->id()]);
        $this->tell($change, $answer);
        $this->say(__('The record stays as it was. Your reason is saved.'));
    }

    public function passOn(int $id): void
    {
        $change = $this->change($id);
        $news = $change->status !== 'elder';
        $change->update(['status' => 'elder']);
        $news && $this->tellElders();
        $this->say(__('An elder will decide this now.'));
    }

    /** The elders, or the administrators while the family has no elder on the site. */
    private function tellElders(): void
    {
        if (! config('family.notify.suggestion')) {
            return;
        }
        $with = fn (Role $role) => User::whereNotNull('approved_at')->where('role', $role)->get();
        $elders = $with(Role::Elder);
        FamilyMail::deliver(($elders->isNotEmpty() ? $elders : $with(Role::Admin))->reject(fn (User $user) => $user->is(auth()->user())), fn () => [
            'subject' => __('A correction for an elder to decide'),
            'lines' => [__('A custodian was not sure about a correction in the family record, and passed it on.')],
            'button' => __('Open the requests'),
            'url' => route('requests'),
        ], [Note::Work, fn () => __('A correction for an elder to decide')]);
    }

    /** Hides the name that a privacy request is about. */
    public function hide(int $id): void
    {
        $person = $this->privacy($id)->person;
        abort_unless($person && auth()->user()->caresFor($person), 403);
        $person->update(['name_hidden' => true]);
        $this->say(__('The name is hidden from other members.'));
    }

    /** Joins a request from someone without an account to the name in the record. */
    public function about(int $id): void
    {
        $request = $this->privacy($id);
        $request->update(['person_id' => Person::find($this->who[$id] ?? null)?->id ?? throw ValidationException::withMessages(['privacy-'.$id => __('First find this person in the family record.')])]);
    }

    public function settle(int $id): void
    {
        $answer = mb_substr(trim($this->answer['privacy-'.$id] ?? ''), 0, 2000);
        $request = $this->privacy($id);
        if ($answer === '') {
            throw ValidationException::withMessages(['privacy-'.$id => __('Please write a short answer.')]);
        }
        $request->settle(auth()->user(), $answer)
            ? $this->say(__('The answer is sent by email.'))
            : $this->say(__('The answer is saved, but the email could not be sent. Write to :email yourself.', ['email' => $request->email]), false);
    }

    private function privacy(int $id): PrivacyRequest
    {
        return PrivacyRequest::toDecide(auth()->user())->with('person')->findOrFail($id);
    }

    private function change(int $id): ChangeRequest
    {
        return ChangeRequest::toDecide(auth()->user())->with('person', 'user')->findOrFail($id);
    }

    /** Whether names can be chosen from it one by one. */
    public static function several(ChangeRequest $change): bool
    {
        return $change->kind === 'list' || count($change->added()) > 1;
    }

    private function reason(string $key): string
    {
        $answer = mb_substr(trim($this->answer[$key] ?? ''), 0, 250);

        return $answer !== '' ? $answer : throw ValidationException::withMessages([$key => __('Please write a short reason.')]);
    }

    private function tell(ChangeRequest $change, ?string $answer): void
    {
        if (config('family.notify.decision') && $change->user && ! $change->user->is(auth()->user())) {
            FamilyMail::deliver($change->user, fn () => [
                'subject' => $answer ? __('About your correction') : __('Your correction is in the record'),
                'lines' => $answer ? [__('A custodian did not change the record. They wrote:')] : array_filter([__('Thank you. A custodian approved the correction you suggested.'), $change->leftOut() ? __('Not added: :names', ['names' => $change->leftOut()]) : null]),
                'quote' => $answer ?: null,
                'button' => __('Corrections I suggested'),
                'url' => route('me', 'corrections'),
            ], [Note::Mine, fn () => $answer ? __('About your correction') : __('Your correction is in the record')]);
        }
    }

    public function render()
    {
        $this->dispatch('requests-counted', count: auth()->user()->requestsWaiting());

        $claims = Claim::where('status', 'waiting')->with('user', 'person.parents.parents', 'person.children', 'person.user')->oldest('id')->get();
        [$confirmed, $unconfirmed] = $claims->partition(fn (Claim $claim) => $claim->user->hasVerifiedEmail());

        $chosen = $claims->filter(fn (Claim $claim) => $claim->person !== null);
        if ($this->email === 'chosen' && $chosen->isEmpty()) {
            $this->email = '';
        }

        $changes = ChangeRequest::toDecide(auth()->user())->with('person.parents', 'person.children', 'user')->oldest('id')->get();
        foreach ($changes as $change) {
            if ($this->several($change)) {
                $this->take[$change->id] ??= array_map(strval(...), array_keys($change->added()));
            }
        }

        return view('livewire.requests', [
            'fathers' => count(array_merge(...array_values(Fathers::open()))),
            'ask' => config('family.choosing') && auth()->user()->isAdmin() ? $this->toAsk()->count() : 0,
            'waiting' => $claims->count(),
            'claims' => match ($this->email) {
                'chosen' => $chosen, 'confirmed' => $confirmed, 'unconfirmed' => $unconfirmed, default => $claims
            },
            'emails' => [
                '' => [__('All'), $claims->count()],
                ...($chosen->isEmpty() ? [] : ['chosen' => [__('Chose a name'), $chosen->count()]]),
                'confirmed' => [__('Email confirmed'), $confirmed->count()],
                'unconfirmed' => [__('Not confirmed yet'), $unconfirmed->count()],
            ],
            'changes' => $changes,
            'privacy' => PrivacyRequest::toDecide(auth()->user())->with('person.parents', 'user')->oldest('id')->get(),
            'wishes' => PrivacyRequest::wishes(),
        ])->title(__('Requests'));
    }
}
