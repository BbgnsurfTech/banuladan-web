<?php

namespace App\Livewire\Admin;

use App\Models\BookOrder;
use App\Models\Change;
use App\Models\ChangeRequest;
use App\Models\Claim;
use App\Models\Custodian;
use App\Models\FundEntry;
use App\Models\Person;
use App\Models\PrivacyRequest;
use App\Models\RecordQuestion;
use App\Models\User;
use App\Support\Assistant;
use App\Support\Backup;
use App\Support\History;
use App\Support\Paystack;
use App\Support\Updates;
use Livewire\Component;

/** Where an administrator starts: what needs attention, and the way to every setting. */
class Overview extends Component
{
    use ForAdmins;

    public function render()
    {
        $last = Backup::all()[0] ?? null;

        return view('livewire.admin.overview', [
            'numbers' => [
                [__('Names in the record'), Person::count(), route('people')],
                [__('Members with an account'), User::whereNotNull('approved_at')->count(), route('admin.access')],
                [__('Custodians'), Custodian::distinct()->count('user_id'), route('admin.access')],
                [__('Requests waiting'), Claim::where('status', 'waiting')->count() + ChangeRequest::whereIn('status', ['waiting', 'elder'])->count() + PrivacyRequest::where('status', 'waiting')->count(), route('requests')],
                [__('Family books paid'), BookOrder::counted()->count(), route('admin.sales')],
                [__('Received for family books'), FundEntry::money((int) BookOrder::counted()->sum('amount')), route('admin.sales')],
            ],
            'todo' => array_filter([
                'two-step' => auth()->user()->hasEnabledTwoFactorAuthentication() ? null : __('Your own account opens with a password alone. Switch on two-step sign-in.'),
                'admin.access' => Custodian::doesntExist() ? __('No house has a custodian yet. Invite the first one.') : null,
                'admin.email' => in_array(config('mail.default'), ['log', 'array'], true) ? __('The site cannot send email yet, so invitations and lost passwords do not arrive.') : null,
                'admin.backups' => ! $last || $last['made_at']->lessThan(now()->subDays(30)) ? __('There is no backup from the last month.') : null,
                'records' => config('family.office') && ($count = RecordQuestion::whereNull('settled_at')->whereHas('answers')->count()) ? __('Questions about the record with an answer, to settle: :count', ['count' => $count]) : null,
                'admin.history' => History::exists() ? null : __('The family book has no history in front yet. Bring it in.'),
                'admin.books' => Paystack::ready() ? null : __('Nobody can pay for a family book yet. Connect Paystack.'),
                'admin.updates' => Updates::available() ? __('A new version of the site is ready.') : null,
            ]),
            'state' => [
                'admin.backups' => $last ? __('Last backup: :when', ['when' => $last['made_at']->locale('en')->timezone(config('family.timezone'))->format('j M Y, H:i')]) : null,
                'admin.updates' => __('Version :version', ['version' => Updates::installed()['version']]),
                'admin.books' => Paystack::ready() ? (Paystack::testing() ? __('Test key') : __('Connected')) : __('Not connected'),
                'admin.ai' => Assistant::ready() ? __('Connected') : __('Not connected'),
            ],
            'changes' => Change::with('subject')->whereNotNull('user_id')->latest('id')->limit(8)->get(),
            'who' => User::whereIn('id', Change::whereNotNull('user_id')->latest('id')->limit(8)->pluck('user_id')->filter())->pluck('name', 'id'),
        ])->title(__('Administration'));
    }
}
