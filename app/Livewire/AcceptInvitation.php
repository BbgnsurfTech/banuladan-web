<?php

namespace App\Livewire;

use App\Enums\Employment;
use App\Enums\Role;
use App\Livewire\Concerns\Tells;
use App\Models\Custodian;
use App\Models\Invitation;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Locked;
use Livewire\Component;

class AcceptInvitation extends Component
{
    use Tells;

    #[Locked]
    public string $token = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    /** Whether they have work at the moment. */
    public string $employment = '';

    public bool $adult = false;

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->email = Invitation::open($token)?->email ?? '';
    }

    public function accept()
    {
        $this->email = mb_strtolower(trim($this->email));
        $data = $this->validate([
            'email' => 'required|email|max:255|unique:users',
            'password' => ['required', 'confirmed', Password::default()],
            'employment' => config('family.employment') ? ['required', Rule::enum(Employment::class)] : 'nullable',
            'adult' => 'accepted',
        ]);

        $user = DB::transaction(function () use ($data) {
            $invitation = Invitation::open($this->token);
            // Deleting first means that two people who press at once cannot both use the link.
            if (! $invitation || ! Invitation::whereKey($invitation->id)->delete() || User::where('person_id', $invitation->person_id)->exists()) {
                return null;
            }
            $user = new User(['name' => $invitation->person->name, 'email' => $data['email'], 'password' => $data['password'], 'locale' => app()->getLocale()]);
            $user->person_id = $invitation->person_id;
            $user->approved_at = now();
            $user->role = $invitation->role;
            $user->save();
            if ($invitation->role === Role::Custodian && $invitation->head_person_id) {
                Custodian::create(['user_id' => $user->id, 'head_person_id' => $invitation->head_person_id]);
            }

            if (config('family.employment')) {
                Profile::answerEmployment($user, Employment::from($data['employment']));
            }

            return $user;
        });

        if (! $user) {
            return null; // the page now says that the link no longer works
        }
        rescue(fn () => $user->sendEmailVerificationNotification());
        Auth::login($user);
        session()->regenerate();

        $this->sayNext(__('Welcome. Your account is open.'));

        return $this->redirectRoute('me');
    }

    public function render()
    {
        return view('livewire.accept-invitation', ['invitation' => Invitation::open($this->token)])->title(__('Your invitation'));
    }
}
