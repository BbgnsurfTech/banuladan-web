<?php

namespace App\Livewire;

use App\Enums\Audience;
use App\Enums\Role;
use App\Models\ChangeRequest;
use App\Models\Person;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** What a member tells about themselves, and who may see it. */
class MyPage extends Component
{
    public array $profile = [];

    public array $visible = [];

    public bool $hidden = false;

    public string $delete_password = '';

    public function mount(): void
    {
        $profile = auth()->user()->profile ?? new Profile;
        foreach (Profile::PARTS as $part) {
            $this->profile[$part] = $part === 'birth_date' ? $profile->birth_date?->format('Y-m-d') : $profile->$part;
            $this->visible[$part] = $profile->audience($part)->value;
        }
        $this->hidden = (bool) auth()->user()->person?->name_hidden;
    }

    public function save(): void
    {
        $data = $this->validate([
            'profile.phone' => 'nullable|string|max:30',
            'profile.email' => 'nullable|email|max:255',
            'profile.town' => 'nullable|string|max:255',
            'profile.address' => 'nullable|string|max:255',
            'profile.birth_date' => 'nullable|date|after:1900-01-01|before_or_equal:'.now()->subYears(18)->format('Y-m-d'),
            'profile.about' => 'nullable|string|max:2000',
            'visible.*' => Rule::enum(Audience::class),
        ], ['profile.birth_date.before_or_equal' => __('Accounts are for people aged 18 or older.')]);

        Profile::updateOrCreate(['user_id' => auth()->id()], [
            ...collect(Profile::PARTS)->mapWithKeys(fn ($part) => [$part => ($data['profile'][$part] ?? null) ?: null]),
            'audiences' => collect($data['visible'])->only(Profile::PARTS)->all(),
        ]);
        if ($person = auth()->user()->person) {
            $person->update(['name_hidden' => $this->hidden]);
        }
        session()->now('status', __('Saved.'));
    }

    /** Removes the login and everything the member told about themselves. The name stays in the family record. */
    public function deleteAccount()
    {
        $this->validate(['delete_password' => 'required|current_password']);
        $user = auth()->user();

        if ($user->isAdmin() && User::where('role', Role::Admin)->whereNotNull('approved_at')->count() < 2) {
            $this->addError('delete_password', __('You are the only administrator. Choose another one first.'));

            return null;
        }

        Auth::logout();
        $user->delete();
        session()->invalidate();
        session()->regenerateToken();

        return $this->redirectRoute('home');
    }

    public function render()
    {
        return view('livewire.my-page', [
            'person' => auth()->user()->person_id ? Person::with('parents.parents')->find(auth()->user()->person_id) : null,
            'suggestions' => ChangeRequest::where('user_id', auth()->id())->with('person')->latest('id')->limit(20)->get(),
        ])->title(__('My page'));
    }
}
