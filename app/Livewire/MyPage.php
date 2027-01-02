<?php

namespace App\Livewire;

use App\Enums\Audience;
use App\Enums\Employment;
use App\Enums\Role;
use App\Livewire\Concerns\AsksPhone;
use App\Livewire\Concerns\KeepsDraft;
use App\Livewire\Concerns\Tells;
use App\Models\ChangeRequest;
use App\Models\Draft;
use App\Models\Person;
use App\Models\Profile;
use App\Models\User;
use App\Support\Pictures;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use RuntimeException;

/** What a member tells about themselves, and who may see it. */
class MyPage extends Component
{
    use AsksPhone, KeepsDraft, Tells, WithFileUploads;

    /** The browser sends a small square that the member cut out of their photo. */
    public $picture = null;

    /** Empty until the member has chosen who sees their picture. */
    public string $picture_for = '';

    /** Whether the picture and the few words may be printed in the family book. It is, unless they say no. */
    public bool $in_book = true;

    public string $brief = '';

    /** Whether they have work, and who sees it besides those who care for their house. */
    public string $employment = '';

    public string $employment_for = 'me';

    public array $profile = [];

    public array $visible = [];

    public bool $hidden = false;

    public string $delete_password = '';

    /** The form as it is saved, to see whether it was changed. */
    #[Locked]
    public string $start = '';

    public function mount(): void
    {
        $this->startOver();
        $this->picture_for = auth()->user()->profile?->picture ? auth()->user()->profile->audience('picture')->value : '';
        $this->in_book = auth()->user()->profile?->in_book ?? true;
        $this->brief = (string) auth()->user()->profile?->brief;
        $this->employment = (string) auth()->user()->profile?->employment?->value;
        $this->employment_for = auth()->user()->profile?->audience('employment')->value ?? 'me';
        $this->openDraft();
    }

    private function now(): string
    {
        return md5(json_encode([array_map(strval(...), $this->profile), $this->visible, $this->country, $this->hidden]));
    }

    protected function draftForm(): ?string
    {
        return 'profile';
    }

    protected function draftData(): ?array
    {
        return $this->now() !== $this->start ? $this->only('profile', 'visible', 'country', 'hidden') : null;
    }

    protected function useDraft(array $data): void
    {
        foreach (['profile', 'visible', 'country'] as $part) {
            $this->$part = [...$this->$part, ...array_intersect_key($data[$part] ?? [], $this->$part)];
        }
        $this->hidden = (bool) ($data['hidden'] ?? $this->hidden);
    }

    protected function keptWords(): string
    {
        return __('Kept as a draft. It is here when you come back.');
    }

    public function removeDraft(int $id): void
    {
        Draft::where('user_id', auth()->id())->findOrFail($id)->delete();
        $this->say(__('The draft is discarded.'));
    }

    protected function startOver(): void
    {
        $profile = auth()->user()->profile ?? new Profile;
        foreach (Profile::PARTS as $part) {
            $this->profile[$part] = $part === 'birth_date' ? $profile->birth_date?->format('Y-m-d') : $profile->$part;
            $this->visible[$part] = $profile->audience($part)->value;
        }
        $this->profile['phone'] = $this->openPhone('phone', $profile->phone);
        $this->hidden = (bool) auth()->user()->person?->name_hidden;
        $this->start = $this->now();
    }

    public function save(): void
    {
        $data = $this->validate([
            'profile.phone' => ['nullable', $this->isPhone('phone')],
            'profile.email' => 'nullable|email|max:255',
            'profile.town' => 'nullable|string|max:255',
            'profile.address' => 'nullable|string|max:255',
            'profile.birth_date' => 'nullable|date|after:1900-01-01|before_or_equal:'.now()->subYears(18)->format('Y-m-d'),
            'profile.about' => 'nullable|string|max:2000',
            'visible.*' => Rule::enum(Audience::class),
        ], ['profile.birth_date.before_or_equal' => __('Accounts are for people aged 18 or older.')]);

        $data['profile']['phone'] = $this->fullPhone('phone', $data['profile']['phone'] ?? null);
        $this->profile['phone'] = $this->openPhone('phone', $data['profile']['phone']);

        Profile::updateOrCreate(['user_id' => auth()->id()], [
            ...collect(Profile::PARTS)->mapWithKeys(fn ($part) => [$part => ($data['profile'][$part] ?? null) ?: null]),
            'audiences' => [...auth()->user()->profile?->audiences ?? [], ...collect($data['visible'])->only(Profile::PARTS)->all()],
        ]);
        if ($person = auth()->user()->person) {
            $person->update(['name_hidden' => $this->hidden]);
        }
        $this->start = $this->now();
        $this->forgetDraft();
        $this->say(__('Saved.'));
    }

    /** Saves a new picture, or only who sees the one that is there. */
    /** The choice about the book, beside the one about who sees the picture on the site. */
    public function printMe(bool $yes): void
    {
        Profile::updateOrCreate(['user_id' => auth()->id()], ['in_book' => $yes]);
        $this->in_book = $yes;
        auth()->user()->unsetRelation('profile');
        $this->say($yes ? __('You are in the next family book that is made.') : __('Your picture and words stay out of the family book.'));
    }

    public function savePicture(): void
    {
        $user = auth()->user();
        $this->validate([
            'picture' => [Rule::requiredIf(! $user->profile?->picture), 'nullable', 'image', 'mimes:jpg,png,webp', 'max:4096', 'dimensions:max_width=4096,max_height=4096'],
            'picture_for' => ['required', Rule::enum(Audience::class)],
        ], [
            'picture_for.required' => __('Choose who may see your picture.'),
            ...array_fill_keys(['picture.required', 'picture.image', 'picture.mimes', 'picture.max', 'picture.dimensions'], __('This picture could not be used. Try another one.')),
        ]);
        // Who sees it comes first, so a new picture is never shown to more people than the member chose.
        Profile::updateOrCreate(['user_id' => $user->id], ['audiences' => [...$user->profile?->audiences ?? [], 'picture' => $this->picture_for]]);

        if ($this->picture) {
            try {
                Pictures::keep($user->refresh(), $this->picture);
            } catch (RuntimeException $e) {
                report($e);
                throw ValidationException::withMessages(['picture' => $e->getMessage()]);
            }
            $this->picture->delete();
            $this->reset('picture');
        }
        $user->refresh();
        $this->say(__('Your picture is saved.'));
    }

    public function saveEmployment(): void
    {
        abort_unless(config('family.employment'), 404);
        $this->validate(['employment' => ['required', Rule::enum(Employment::class)], 'employment_for' => ['required', Rule::enum(Audience::class)]]);
        Profile::answerEmployment(auth()->user(), Employment::from($this->employment), Audience::from($this->employment_for));
        $this->say(__('Saved.'));
    }

    public function saveBook(): void
    {
        $this->brief = trim($this->brief);
        $this->validate(['in_book' => 'boolean', 'brief' => 'nullable|string|max:160']);
        Profile::updateOrCreate(['user_id' => auth()->id()], ['in_book' => $this->in_book, 'brief' => $this->brief ?: null]);
        auth()->user()->refresh();
        $this->say($this->in_book ? __('You are in the next family book that is made.') : __('Your picture and words stay out of the family book.'));
    }

    public function removePicture(): void
    {
        Pictures::remove(auth()->user());
        $this->reset('picture', 'picture_for');
        auth()->user()->refresh();
        $this->say(__('Your picture is removed.'));
    }

    /** The summary of the week by email, on or off. */
    public function switchWeekly(): void
    {
        $user = auth()->user();
        $user->forceFill(['weekly_email' => ! $user->weekly_email])->save();
        $this->say($user->weekly_email ? __('You get the weekly email.') : __('You get no weekly email any more.'));
    }

    /** Removes the login and everything the member told about themselves. The name stays in the family record. */
    public function deleteAccount()
    {
        $this->validate(['delete_password' => 'required|current_password']);
        $user = auth()->user();

        if ($user->isAdmin() && User::where('role', Role::Admin)->whereNotNull('approved_at')->count() < 2) {
            throw ValidationException::withMessages(['delete_password' => __('You are the only administrator. Choose another one first.')]);
        }

        Auth::logout();
        $user->delete();
        session()->invalidate();
        session()->regenerateToken();
        $this->sayNext(__('Your account is deleted.'));

        return $this->redirectRoute('home');
    }

    public function render()
    {
        return view('livewire.my-page', [
            'booked' => auth()->user()->profile?->in_book !== false,
            'person' => auth()->user()->person_id ? Person::with('parents.parents')->find(auth()->user()->person_id) : null,
            'face' => auth()->user()->profile?->picture ? route('picture', auth()->user()->profile->picture) : null,
            'drafts' => Draft::listFor(auth()->user()),
            'suggestions' => ChangeRequest::where('user_id', auth()->id())->with('person')->latest('id')->limit(20)->get(),
        ])->title(__('My page'));
    }
}
