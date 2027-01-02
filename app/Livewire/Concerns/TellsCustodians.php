<?php

namespace App\Livewire\Concerns;

use App\Enums\Note;
use App\Enums\Role;
use App\Models\Person;
use App\Models\User;
use App\Notifications\FamilyMail;

trait TellsCustodians
{
    /** Goes to the custodians of this house. If nobody looks after it yet, to the administrators. */
    protected function tellCustodians(Person $about): void
    {
        if (! config('family.notify.suggestion')) {
            return;
        }
        $custodians = User::whereNotNull('approved_at')->where('role', Role::Custodian)->get()->filter(fn (User $user) => $user->caresFor($about));
        $to = $custodians->isNotEmpty() ? $custodians : User::whereNotNull('approved_at')->where('role', Role::Admin)->get();

        FamilyMail::deliver($to->reject(fn (User $user) => $user->is(auth()->user())), fn () => [
            'subject' => __('A correction to look at'),
            'lines' => [__('A relative suggested a correction in the family record.')],
            'button' => __('Open the requests'),
            'url' => route('requests'),
        ], [Note::Work, fn () => __('A correction to look at')]);
    }
}
