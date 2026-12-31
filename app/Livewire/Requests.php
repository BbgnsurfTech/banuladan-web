<?php

namespace App\Livewire;

use App\Livewire\Concerns\Tells;
use App\Models\ChangeRequest;
use App\Models\Claim;
use App\Models\Person;
use App\Notifications\FamilyMail;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Session;
use Livewire\Component;

/** Where custodians, elders and administrators decide who joins and what changes. */
class Requests extends Component
{
    use Tells;

    /** Whose requests show: "confirmed" or "unconfirmed" email, or everyone. Kept until the person signs out. */
    #[Session]
    public string $email = '';

    /** @var array<int, ?int> the record chosen for each person who asks to join */
    public array $record = [];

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
            $change->approve(auth()->user());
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
        $this->change($id)->update(['status' => 'elder']);
        $this->say(__('An elder will decide this now.'));
    }

    private function change(int $id): ChangeRequest
    {
        return ChangeRequest::toDecide(auth()->user())->with('person', 'user')->findOrFail($id);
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
                'lines' => $answer ? [__('A custodian did not change the record. They wrote:')] : [__('Thank you. A custodian approved the correction you suggested.')],
                'quote' => $answer ?: null,
                'button' => __('My page'),
                'url' => route('me'),
            ]);
        }
    }

    public function render()
    {
        $this->dispatch('requests-counted', count: auth()->user()->requestsWaiting());

        $claims = Claim::where('status', 'waiting')->with('user')->oldest('id')->get();
        [$confirmed, $unconfirmed] = $claims->partition(fn (Claim $claim) => $claim->user->hasVerifiedEmail());

        return view('livewire.requests', [
            'waiting' => $claims->count(),
            'claims' => match ($this->email) {
                'confirmed' => $confirmed, 'unconfirmed' => $unconfirmed, default => $claims
            },
            'emails' => [
                '' => [__('All'), $claims->count()],
                'confirmed' => [__('Email confirmed'), $confirmed->count()],
                'unconfirmed' => [__('Not confirmed yet'), $unconfirmed->count()],
            ],
            'changes' => ChangeRequest::toDecide(auth()->user())->with('person.parents', 'user')->oldest('id')->get(),
        ])->title(__('Requests'));
    }
}
