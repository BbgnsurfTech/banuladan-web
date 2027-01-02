<?php

namespace App\Livewire;

use App\Enums\IdeaStatus;
use App\Enums\Note;
use App\Livewire\Concerns\KeepsDraft;
use App\Livewire\Concerns\SlowsDown;
use App\Livewire\Concerns\Tells;
use App\Models\Idea;
use App\Notifications\FamilyMail;
use App\Support\Answerer;
use App\Support\Assistant;
use App\Support\IdeaHelp;
use App\Support\Voices;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

/** What members would like this site to do. They type or speak it, want the same as others, and administrators answer. */
class Ideas extends Component
{
    use KeepsDraft, SlowsDown, Tells, WithPagination;

    private const PAGE = 12;

    /** A status, "mine", or empty for everything that is not done. */
    #[Url]
    public string $list = '';

    public string $title = '';

    public string $text = '';

    public bool $named = true;

    /** The idea that an administrator answers now. */
    public ?int $answering = null;

    public string $status = '';

    public string $answer = '';

    public string $done = '';

    public string $problem = '';

    public function boot(): void
    {
        abort_unless(config('family.ideas'), 404);
    }

    public function mount(): void
    {
        $this->openDraft();
    }

    public function show(string $list): void
    {
        $this->list = $list;
        $this->answering = null;
        $this->resetPage();
    }

    /** What was spoken is here as an upload. It becomes words in the form, and the sound is deleted. */
    public function listen(string $token): void
    {
        $user = auth()->user();
        abort_unless(IdeaHelp::hears() && Voices::has($user->id, $token), 404);
        $file = Voices::part($user->id, $token);
        $sound = filesize($file) <= (IdeaHelp::LONGEST + 5) * 32000 ? (string) file_get_contents($file) : '';
        Voices::forget($user->id, $token);
        if (Voices::typeOf($sound) !== 'audio/wav') {
            $this->problem = __('The recording did not arrive. Please try again, or type it.');

            return;
        }
        if (! Answerer::spend($user)) {
            $this->problem = __('You have used :helper as often as you can for one day. Please come back tomorrow.', ['helper' => Assistant::name()]);

            return;
        }

        try {
            $found = IdeaHelp::write($sound);
        } catch (RuntimeException $e) {
            $this->problem = Answerer::failed($user, $e).' '.__('You can also type it.');

            return;
        }
        if ($found['text'] === '') {
            $this->problem = __(':helper could not understand the words. Try again in a quiet place, or type it.', ['helper' => Assistant::name()]);

            return;
        }
        $this->resetValidation();
        // Someone can speak again to add something.
        $this->text = trim($this->text."\n\n".$found['text']);
        $this->title = trim($this->title) !== '' ? $this->title : $found['title'];
        $this->storeDraft();
        $this->done = __(':helper wrote it down. Read it, correct what is wrong, and then send it.', ['helper' => Assistant::name()]);
    }

    public function send(): void
    {
        $this->title = trim($this->title);
        $this->text = trim($this->text);
        $this->validate(['title' => 'nullable|string|max:120', 'text' => 'required|string|max:3000', 'named' => 'boolean'], ['text.required' => __('Write or say your suggestion first.')]);
        $this->slowDown('idea-'.auth()->id(), 20, 'text');
        Idea::create(['user_id' => auth()->id(), 'title' => $this->title ?: Str::limit((string) preg_replace('/\s+/u', ' ', $this->text), 80, '…'), 'text' => $this->text, 'named' => $this->named]);
        $this->forgetDraft();
        $this->startOver();
        $this->show('');
        $this->done = __('Thank you. Your suggestion is in the list, and the administrators read it.');
    }

    /** Wants it too, or no longer. */
    public function want(int $id): void
    {
        $idea = $this->idea($id);
        abort_if($idea->user_id === auth()->id(), 403);
        $idea->supporters()->toggle(auth()->id());
    }

    public function remove(int $id): void
    {
        $idea = $this->idea($id);
        abort_unless($idea->user_id === auth()->id() || auth()->user()->isAdmin(), 403);
        $idea->delete();
        $this->done = __('The suggestion is deleted.');
    }

    public function startAnswer(int $id): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $idea = $this->idea($id);
        $this->resetValidation();
        $this->answering = $id;
        $this->status = $idea->status->value;
        $this->answer = (string) $idea->answer;
    }

    public function saveAnswer(): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $idea = $this->idea((int) $this->answering);
        $this->answer = trim($this->answer);
        $this->validate(['status' => ['required', Rule::enum(IdeaStatus::class)], 'answer' => 'nullable|string|max:1000']);
        $idea->fill(['status' => $this->status, 'answer' => $this->answer ?: null]);
        $news = $idea->isDirty(['status', 'answer']);
        $idea->save();
        $this->reset('answering', 'status', 'answer');
        $this->done = __('Saved.');
        if ($news && $idea->user_id !== auth()->id()) {
            FamilyMail::deliver($idea->user, fn () => [
                'subject' => __('News about your suggestion'),
                'lines' => [__('Your suggestion ":title" is now marked: :status.', ['title' => $idea->title, 'status' => $idea->status->label()])],
                'quote' => $idea->answer,
                'button' => __('See the suggestions'),
                'url' => route('ideas', ['list' => 'mine']),
            ], [Note::Mine, fn () => __('News about your suggestion')]);
        }
    }

    private function idea(int $id): Idea
    {
        return Idea::shown()->findOrFail($id);
    }

    private function narrowed(string $list): Builder
    {
        return match (true) {
            $list === 'mine' => Idea::shown()->where('user_id', auth()->id()),
            IdeaStatus::tryFrom($list) !== null => Idea::shown()->where('status', $list),
            default => Idea::shown()->whereIn('status', [IdeaStatus::New, IdeaStatus::Planned]),
        };
    }

    protected function draftForm(): ?string
    {
        return 'idea-new';
    }

    protected function draftData(): ?array
    {
        return trim($this->title.$this->text) === '' ? null : $this->only('title', 'text', 'named');
    }

    protected function useDraft(array $data): void
    {
        $this->title = (string) ($data['title'] ?? '');
        $this->text = (string) ($data['text'] ?? '');
        $this->named = (bool) ($data['named'] ?? true);
    }

    protected function startOver(): void
    {
        $this->reset('title', 'text', 'named');
    }

    /** The open suggestions as text, for whoever builds the site. Without the names of the writers. */
    private function asText(): string
    {
        return $this->narrowed('')->withCount('supporters')->orderByDesc('supporters_count')->orderBy('id')->limit(200)->get()
            ->map(fn (Idea $idea, int $at) => ($at + 1).'. '.$idea->title.' ('.$idea->status->label().', '.__('Wanted by: :count', ['count' => $idea->supporters_count + 1]).")\n".$idea->text)->implode("\n\n");
    }

    public function render()
    {
        $user = auth()->user();
        $counts = ['' => [__('Open'), ''], 'new' => [IdeaStatus::New->label(), 'new'], 'planned' => [IdeaStatus::Planned->label(), 'planned'], 'done' => [IdeaStatus::Done->label(), 'done'], 'later' => [IdeaStatus::Later->label(), 'later'], 'mine' => [__('Mine'), 'mine']];
        isset($counts[$this->list]) || $this->list = '';

        return view('livewire.ideas', [
            'ideas' => $this->narrowed($this->list)->with('user.person')->withCount('supporters')->withExists(['supporters as wanted' => fn (Builder $q) => $q->whereKey($user->id)])
                ->orderByDesc('supporters_count')->latest('id')->paginate(self::PAGE),
            'counts' => array_map(fn (array $one) => [$one[0], $this->narrowed($one[1])->count()], $counts),
            'hears' => IdeaHelp::hears(),
            'admin' => $user->isAdmin(),
            'copy' => $user->isAdmin() ? $this->asText() : '',
        ])->title(__('Suggestions'));
    }
}
