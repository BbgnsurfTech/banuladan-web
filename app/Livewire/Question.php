<?php

namespace App\Livewire;

use App\Enums\Audience;
use App\Livewire\Concerns\Tells;
use App\Models\Profile;
use Livewire\Component;

/** One short question at the top of a page, for members who joined before the site asked it. It waits for the next visit when they press "Later". */
class Question extends Component
{
    use Tells;

    /** Which question is open for this member, if any. */
    private function open(): ?string
    {
        $user = auth()->user();
        $profile = $user?->isMember() && $user->person_id ? $user->profile : null;

        return match (true) {
            $profile?->picture && $profile->in_book === null && $profile->audience('picture') === Audience::Members && ! session('later.book') => 'book',
            default => null,
        };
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
        if ($open = $this->open()) {
            session(["later.$open" => true]);
        }
    }

    public function render()
    {
        return view('livewire.question', ['question' => $this->open()]);
    }
}
