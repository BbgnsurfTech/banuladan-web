<?php

namespace App\Livewire;

use App\Enums\Note;
use App\Enums\Occasion;
use App\Livewire\Concerns\InNews;
use App\Livewire\Concerns\SlowsDown;
use App\Livewire\Concerns\Tells;
use App\Models\Person;
use App\Models\Post;
use App\Models\PostComment;
use App\Models\PostReply;
use App\Notifications\FamilyMail;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ShowPost extends Component
{
    use InNews, SlowsDown, Tells;

    #[Locked]
    public Post $post;

    public string $comment = '';

    public string $coming = '';

    public string $guests = '0';

    /** Someone to name in the announcement or the photograph. */
    public ?int $who = null;

    public string $reason = '';

    public string $done = '';

    public function hydrate(): void
    {
        $this->look();
    }

    public function mount(): void
    {
        $this->look();
        if ($mine = $this->post->answers()->where('user_id', auth()->id())->first()) {
            $this->fill(['coming' => $mine->coming, 'guests' => (string) $mine->guests]);
        }
    }

    /** Checked on every action too, because it can be taken down while someone reads it. */
    private function look(): void
    {
        $this->post->load(['user.person', 'house']);
        abort_unless($this->post->seenBy(auth()->user()), 404);
    }

    public function speak(): void
    {
        abort_if((bool) $this->post->stopped_at, 403);
        $this->comment = trim($this->comment);
        $this->validate(['comment' => 'required|string|max:1000']);
        $this->slowDown('comment-'.auth()->id(), 60, 'comment');
        $this->post->comments()->create(['user_id' => auth()->id(), 'text' => $this->comment]);
        $this->reset('comment');
        $this->done = __('Your words are on the page.');
    }

    public function removeComment(int $id): void
    {
        $comment = $this->post->comments()->findOrFail($id);
        abort_unless($this->mayRemove($comment), 403);
        $comment->delete();
        $this->done = __('Removed.');
    }

    public function answer(string $coming): void
    {
        abort_unless($this->asksReplies() && in_array($coming, PostReply::COMING, true), 403);
        $this->guests = trim($this->guests) === '' || $coming === 'no' ? '0' : trim($this->guests);
        $this->validate(['guests' => 'integer|min:0|max:50']);
        $this->post->answers()->updateOrCreate(['user_id' => auth()->id()], ['coming' => $coming, 'guests' => (int) $this->guests]);
        $this->coming = $coming;
        $this->done = __('Your reply is saved. You can change it until the day.');
    }

    public function updatedWho(): void
    {
        $person = $this->who ? Person::visibleTo(auth()->user())->find($this->who) : null;
        $this->reset('who');
        if (! $person) {
            return;
        }
        abort_unless($this->mayName(), 403);
        $this->slowDown('name-'.auth()->id(), 100, 'who');
        if (! $this->post->people()->whereKey($person->id)->exists()) {
            $this->post->people()->attach($person->id, ['user_id' => auth()->id()]);
        }
        $this->done = __(':name is added.', ['name' => $person->displayName()]);
    }

    public function removePerson(int $id): void
    {
        $person = $this->post->people()->findOrFail($id);
        abort_unless($this->mayUnname($person), 403);
        $this->post->people()->detach($id);
        $this->done = __('Removed.');
    }

    public function delete()
    {
        abort_unless($this->post->belongsToViewer(auth()->user()), 403);
        $this->post->delete();
        $this->sayNext(__('Your announcement is deleted.'));

        return $this->redirectRoute('news', navigate: true);
    }

    public function takeDown(): void
    {
        abort_unless($this->post->caredForBy(auth()->user()), 403);
        $this->reason = trim($this->reason);
        $this->validate(['reason' => 'required|string|max:250'], ['reason.required' => __('Write a short reason. The writer reads it.')]);
        $this->post->update(['stopped_at' => now(), 'stopped_by_id' => auth()->id(), 'stopped_because' => $this->reason]);
        $this->reset('reason');
        $this->done = __('It is taken down. The writer can read your reason.');
        $post = $this->post;
        FamilyMail::deliver($post->user, fn () => [
            'subject' => __('Your announcement was taken down'),
            'lines' => [__('Relatives no longer see ":title" in Family life. The reason:', ['title' => $post->words()['title']])],
            'quote' => $post->stopped_because,
            'button' => __('Open my announcement'),
            'url' => route('news.show', $post),
        ], [Note::Mine, fn () => __('Your announcement was taken down')]);
    }

    public function putBack(): void
    {
        abort_unless($this->post->caredForBy(auth()->user()), 403);
        $this->post->update(['stopped_at' => null, 'stopped_by_id' => null, 'stopped_because' => null]);
        $this->done = __('Relatives see it again.');
    }

    private function asksReplies(): bool
    {
        return $this->post->replies && ! $this->post->stopped_at && ! $this->post->isOver();
    }

    /** Everyone may say who is in an old photograph. In other news only the writer names people. */
    private function mayName(): bool
    {
        return ! $this->post->stopped_at && ($this->post->kind === Occasion::Photograph || $this->post->belongsToViewer(auth()->user()));
    }

    private function mayUnname(Person $person): bool
    {
        $viewer = auth()->user();

        return in_array($viewer->id, [$this->post->user_id, (int) $person->pivot->user_id], true) || $viewer->person_id === $person->id || $this->post->caredForBy($viewer);
    }

    private function mayRemove(PostComment $comment): bool
    {
        $viewer = auth()->user();

        return $comment->user_id === $viewer->id || $this->post->belongsToViewer($viewer) || $this->post->caredForBy($viewer);
    }

    public function render()
    {
        $viewer = auth()->user();
        $own = $this->post->belongsToViewer($viewer);
        $answers = $this->post->replies ? $this->post->answers()->with('user.person')->get() : collect();

        return view('livewire.show-post', [
            'words' => $this->post->words(),
            'own' => $own,
            'cares' => $this->post->caredForBy($viewer),
            'people' => $this->post->people()->with('parents')->get(),
            'comments' => $this->post->comments()->with('user.person')->get(),
            'asks' => $this->asksReplies(),
            'names' => $this->mayName(),
            'answers' => $answers,
            'expected' => $answers->where('coming', 'yes')->sum(fn (PostReply $reply) => 1 + $reply->guests),
            'hosts' => $own || $viewer->overseesAll(),
            'mayRemove' => $this->mayRemove(...),
            'mayUnname' => $this->mayUnname(...),
            'share' => 'https://wa.me/?text='.rawurlencode($this->post->words()['title']."\n".route('news.show', $this->post)),
        ])->title($this->post->words()['title']);
    }
}
