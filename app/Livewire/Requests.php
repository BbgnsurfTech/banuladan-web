<?php

namespace App\Livewire;

use App\Models\ChangeRequest;
use App\Models\Claim;
use App\Models\Person;
use App\Models\User;
use App\Notifications\FamilyMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/** Where custodians, elders and administrators decide who joins and what changes. */
class Requests extends Component
{
    /** @var array<int, ?int> the record chosen for each person who asks to join */
    public array $record = [];

    /** @var array<string, string> reasons, by "claim-1" or "change-1" */
    public array $answer = [];

    public function boot(): void
    {
        abort_unless(auth()->user()?->decides(), 403);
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

        $user = DB::transaction(function () use ($id, $person, $field) {
            $claim = Claim::where('status', 'waiting')->lockForUpdate()->findOrFail($id);
            if (User::where('person_id', $person->id)->exists()) {
                throw ValidationException::withMessages([$field => __('This person already has an account.')]);
            }
            if (! $claim->user->hasVerifiedEmail()) {
                throw ValidationException::withMessages([$field => __('Their email address is not confirmed yet.')]);
            }
            $claim->update(['status' => 'approved', 'decided_by_id' => auth()->id()]);
            $claim->user->forceFill(['person_id' => $person->id, 'approved_at' => now()])->save();

            return $claim->user;
        });

        FamilyMail::deliver($user, fn () => [
            'subject' => __('You can come in'),
            'lines' => [__('A custodian confirmed who you are. You can now see the family record.')],
            'button' => __('Open the family record'),
            'url' => route('people'),
        ]);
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
    }

    public function decline(int $id): void
    {
        $change = $this->change($id);
        $answer = $this->reason('change-'.$id);
        $change->update(['status' => 'refused', 'answer' => $answer, 'decided_by_id' => auth()->id()]);
        $this->tell($change, $answer);
    }

    public function passOn(int $id): void
    {
        $this->change($id)->update(['status' => 'elder']);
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
        return view('livewire.requests', [
            'claims' => Claim::where('status', 'waiting')->with('user')->oldest('id')->get(),
            'changes' => ChangeRequest::toDecide(auth()->user())->with('person.parents', 'user')->oldest('id')->get(),
        ])->title(__('Requests'));
    }
}
