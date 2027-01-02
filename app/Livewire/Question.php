<?php

namespace App\Livewire;

use App\Enums\Audience;
use App\Enums\Employment;
use App\Livewire\Concerns\Tells;
use App\Models\Profile;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** One short question at the top of a page, for members who joined before the site asked it. It waits for the next visit when they press "Later". */
class Question extends Component
{
    use Tells;

    public string $employment = '';

    /** Who wrote down a job they have now only has to confirm it. */
    public function mount(): void
    {
        if ($this->open() === 'employment' && auth()->user()->talents()->where('kind', 'work')->where('current', true)->exists()) {
            $this->employment = Employment::Employed->value;
        }
    }

    /** Which question is open for this member, if any. */
    private function open(): ?string
    {
        $user = auth()->user();
        if (! $user?->isMember() || ! $user->person_id || session('later')) {
            return null;
        }
        $profile = $user->profile;

        return match (true) {
            config('family.employment') && ! $profile?->employment => 'employment',
            $profile?->picture && $profile->in_book === null && $profile->audience('picture') === Audience::Members => 'book',
            default => null,
        };
    }

    public function saveEmployment(): void
    {
        abort_unless($this->open() === 'employment', 404);
        $this->validate(['employment' => ['required', Rule::enum(Employment::class)]]);
        Profile::answerEmployment(auth()->user(), $answer = Employment::from($this->employment));
        $this->say($answer === Employment::Looking && config('family.opportunities') ? __('Thank you. Look under Opportunities for jobs and training that relatives shared.') : __('Thank you. You can change your answer on My page.'));
    }

    public function book(bool $yes): void
    {
        abort_unless($this->open() === 'book', 404);
        Profile::where('user_id', auth()->id())->update(['in_book' => $yes]);
        auth()->user()->unsetRelation('profile');
        $this->say($yes ? __('Thank you. Under My page you can add a few words for the book.') : __('Your picture and words stay out of the family book.'));
    }

    public function later(): void
    {
        session(['later' => true]);
    }

    public function render()
    {
        return view('livewire.question', ['question' => $this->open()]);
    }
}
