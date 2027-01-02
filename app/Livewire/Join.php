<?php

namespace App\Livewire;

use App\Enums\Employment;
use App\Enums\Note;
use App\Livewire\Concerns\AsksPhone;
use App\Livewire\Concerns\KeepsDraft;
use App\Livewire\Concerns\SlowsDown;
use App\Livewire\Concerns\Tells;
use App\Models\Claim;
use App\Models\Profile;
use App\Models\User;
use App\Notifications\FamilyMail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

/** For a relative without an invitation. No name in the record is shown before a custodian says yes. */
class Join extends Component
{
    use AsksPhone, KeepsDraft, SlowsDown, Tells;

    public string $full_name = '';

    public string $parents = '';

    public string $grandparents = '';

    public string $phone = '';

    public string $note = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    /** Whether they have work at the moment. */
    public string $employment = '';

    public bool $adult = false;

    public function mount(): void
    {
        $this->openPhone('phone', null);
        $this->openDraft();
    }

    protected function draftForm(): ?string
    {
        return 'join';
    }

    /** Never the password. */
    protected function draftData(): ?array
    {
        $data = $this->only('full_name', 'parents', 'grandparents', 'country', 'phone', 'note', 'email', 'employment');

        return trim(implode('', array_filter($data, is_string(...)))) !== '' ? $data : null;
    }

    protected function useDraft(array $data): void
    {
        $this->fill(collect($data)->only('full_name', 'parents', 'grandparents', 'country', 'phone', 'note', 'email', 'employment')->all());
    }

    protected function startOver(): void
    {
        $this->reset();
        $this->openPhone('phone', null);
    }

    public function send()
    {
        abort_unless(config('family.joining'), 403);
        $this->email = mb_strtolower(trim($this->email));
        $data = $this->validate([
            'full_name' => 'required|string|max:255',
            'parents' => 'required|string|max:255',
            'grandparents' => 'nullable|string|max:255',
            'phone' => ['nullable', $this->isPhone('phone')],
            'note' => 'nullable|string|max:1000',
            'email' => 'required|email|max:255|unique:users',
            'password' => ['required', 'confirmed', Password::default()],
            'employment' => config('family.employment') ? ['required', Rule::enum(Employment::class)] : 'nullable',
            'adult' => 'accepted',
        ]);
        $data['phone'] = $this->fullPhone('phone', $data['phone']);
        $this->slowDown('join', 10, 'email');

        $user = DB::transaction(function () use ($data) {
            $user = User::create(['name' => $data['full_name'], 'email' => $data['email'], 'password' => $data['password'], 'locale' => app()->getLocale()]);
            Claim::create(['user_id' => $user->id, ...collect($data)->only('full_name', 'parents', 'grandparents', 'phone', 'note')->map(fn ($v) => $v ?: null)]);

            if (config('family.employment')) {
                Profile::answerEmployment($user, Employment::from($data['employment']));
            }

            return $user;
        });
        $this->forgetDraft();
        rescue(fn () => $user->sendEmailVerificationNotification());
        self::tellDeciders();
        Auth::login($user);
        session()->regenerate();

        $this->sayNext(__('Your request is sent. Now press the link in the email that we sent you.'));

        return $this->redirectRoute('waiting');
    }

    /** The email says only that someone is waiting, because custodians read it outside the platform. */
    public static function tellDeciders(): void
    {
        if (! config('family.notify.join')) {
            return;
        }
        FamilyMail::deliver(User::whereNotNull('approved_at')->whereIn('role', config('family.notify.join_roles'))->get(), fn () => [
            'subject' => __('Someone asks to join'),
            'lines' => [__('A relative without an invitation asks to join. Please see if you know them.')],
            'button' => __('Open the requests'),
            'url' => route('requests'),
        ], [Note::Work, fn () => __('Someone asks to join')]);
    }

    public function render()
    {
        return view('livewire.join')->title(__('Ask to join'));
    }
}
