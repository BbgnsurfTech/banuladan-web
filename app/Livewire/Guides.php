<?php

namespace App\Livewire;

use App\Enums\Field;
use App\Enums\Note;
use App\Livewire\Concerns\InDirectory;
use App\Livewire\Concerns\InOpportunities;
use App\Livewire\Concerns\SlowsDown;
use App\Livewire\Concerns\Tells;
use App\Models\Guidance;
use App\Models\Talent;
use App\Models\User;
use App\Notifications\FamilyMail;
use App\Support\Text;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Relatives who guide others: finding one, asking them, and what the two agree to do. */
class Guides extends Component
{
    use InDirectory, InOpportunities, SlowsDown, Tells, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $field = '';

    /** The number in the record of the guide who is being asked. */
    #[Url]
    public string $with = '';

    public string $wish = '';

    /** @var array<int, string> by the id of the guidance */
    public array $answer = [];

    /** @var array<int, string> */
    public array $step = [];

    public function updated(string $property): void
    {
        in_array($property, ['search', 'field'], true) && $this->resetPage();
    }

    public function choose(string $with): void
    {
        $this->with = $with;
        $this->reset('wish');
        $this->resetValidation();
    }

    private function chosen(): ?User
    {
        return $this->with === '' ? null : Guidance::guides(auth()->user())->whereHas('person', fn ($q) => $q->where('record_no', $this->with))->with(['person.parents.parents', 'profile'])->first();
    }

    public function ask(): void
    {
        $viewer = auth()->user();
        abort_unless($guide = $this->chosen(), 404);
        $this->wish = trim($this->wish);
        $this->validate(['wish' => 'required|string|max:1000'], ['wish.required' => __('Write what you would like help with.')]);
        $between = Guidance::open()->where('guide_id', $guide->id)->where('learner_id', $viewer->id)->exists();
        $problem = match (true) {
            $between => __('You already asked this relative. It stands under “My guidance”.'),
            Guidance::where('learner_id', $viewer->id)->where('status', 'waiting')->count() >= Guidance::ASKED => __('You already have :count requests waiting. Wait for an answer first, or take one back.', ['count' => Guidance::ASKED]),
            $this->isFull($guide) => __('This relative guides as many people as they can now. Please choose someone else.'),
            default => null,
        };
        if ($problem) {
            throw ValidationException::withMessages(['wish' => $problem]);
        }
        $this->slowDown('guidance-'.$viewer->id, 10, 'wish');
        Guidance::create(['guide_id' => $guide->id, 'learner_id' => $viewer->id, 'wish' => $this->wish]);
        $name = $viewer->person?->name_hidden ? null : $viewer->shownName();
        $this->tell($guide, fn () => [
            'subject' => __('A relative asks for your guidance'),
            'lines' => [$name ? __(':name would like you to guide them. You decide, and can also say no.', ['name' => $name]) : __('A relative would like you to guide them. You decide, and can also say no.')],
            'button' => __('Read and answer'), 'url' => route('guides'),
        ], fn () => __('A relative asks for your guidance'));
        $this->reset('wish', 'with');
        $this->say(__('Your request is sent. You get an email when there is an answer.'));
    }

    private function isFull(User $guide): bool
    {
        return Guidance::where('guide_id', $guide->id)->where('status', 'going')->count() >= Guidance::MOST;
    }

    public function decide(int $id, bool $yes): void
    {
        $guidance = Guidance::where('guide_id', auth()->id())->where('status', 'waiting')->findOrFail($id);
        $this->answer[$id] = trim($this->answer[$id] ?? '');
        $this->validate(["answer.$id" => ($yes ? 'required' : 'nullable').'|string|max:1000'], ["answer.$id.required" => __('Write how and when they can reach you.')]);
        if ($yes && $this->isFull(auth()->user())) {
            throw ValidationException::withMessages(["answer.$id" => __('You guide :count relatives already. Finish with one of them first.', ['count' => Guidance::MOST])]);
        }
        $guidance->update(['status' => $yes ? 'going' : 'declined', 'answer' => $this->answer[$id] ?: null]);
        unset($this->answer[$id]);
        $this->tell($guidance->learner, fn () => [
            'subject' => $yes ? __('Your guide said yes') : __('An answer to your request for guidance'),
            'lines' => [$yes ? __('Read how you can reach them, and write down together what you want to do.') : __('This relative cannot guide you now. Please ask someone else. Many relatives offer to help.')],
            'button' => __('Read the answer'), 'url' => route('guides'),
        ], fn () => __('An answer to your request for guidance'));
        $this->say($yes ? __('You guide this relative now. They get an email.') : __('Your answer is sent.'));
    }

    /** By the one who asked, as long as there is no answer. */
    public function takeBack(int $id): void
    {
        Guidance::where('learner_id', auth()->id())->where('status', 'waiting')->findOrFail($id)->delete();
        $this->say(__('Your request is taken back.'));
    }

    private function going(int $id): Guidance
    {
        return Guidance::of(auth()->user())->where('status', 'going')->findOrFail($id);
    }

    public function addStep(int $id): void
    {
        $guidance = $this->going($id);
        $this->step[$id] = trim($this->step[$id] ?? '');
        $this->validate(["step.$id" => 'required|string|max:200']);
        if ($guidance->steps()->count() >= Guidance::STEPS) {
            throw ValidationException::withMessages(["step.$id" => __('These are many steps. Remove one first.')]);
        }
        $guidance->steps()->create(['text' => $this->step[$id]]);
        unset($this->step[$id]);
    }

    public function tick(int $id, int $step): void
    {
        $step = $this->going($id)->steps()->findOrFail($step);
        $step->update(['done_at' => $step->done_at ? null : now()]);
    }

    public function removeStep(int $id, int $step): void
    {
        $this->going($id)->steps()->findOrFail($step)->delete();
    }

    public function finish(int $id): void
    {
        $this->going($id)->update(['status' => 'ended']);
        $this->say(__('This guidance is finished.'));
    }

    private function tell(User $to, callable $text, callable $phone): void
    {
        if (config('family.notify.guidance') && $to->isMember()) {
            FamilyMail::deliver($to, $text(...), [Note::Mine, $phone(...)]);
        }
    }

    public function render()
    {
        $viewer = auth()->user();
        $like = fn ($word) => '% '.addcslashes($word, '%_\\').'%';
        $guides = Guidance::guides($viewer)
            ->when(Field::tryFrom($this->field), fn ($q, $field) => $q->whereHas('talents', fn ($t) => $t->seenBy($viewer)->where('field', $field)))
            ->when(array_filter(explode(' ', Text::fold($this->search)), filled(...)), function ($q, $words) use ($viewer, $like) {
                foreach ($words as $word) {
                    $q->where(fn ($q) => $q->whereHas('person', fn ($p) => $p->where('search_text', 'like', $like($word)))
                        ->orWhereHas('profile', fn ($p) => $p->where('advice', 'like', '%'.addcslashes($word, '%_\\').'%'))
                        ->orWhereHas('talents', fn ($t) => $t->seenBy($viewer)->where('search_text', 'like', $like($word))));
                }
            })
            ->join('people', 'people.id', '=', 'users.person_id')->orderBy('people.name')->orderBy('users.id')->select('users.*')
            ->with(['person.parents.parents', 'profile'])->paginate(18);
        $all = Guidance::of($viewer)->with(['guide.person', 'learner.person', 'steps'])->latest('id')->get();

        return view('livewire.guides', [
            'guides' => $guides,
            'talents' => Talent::seenBy($viewer)->whereIn('user_id', $guides->pluck('id'))->inOrder()->get()->groupBy('user_id'),
            'chosen' => $this->chosen(),
            'open' => $all->whereIn('status', ['waiting', 'going'])->sortBy(fn (Guidance $one) => [$one->status === 'waiting' && $one->guide_id === $viewer->id ? 0 : 1, -$one->id])->values(),
            'over' => $all->whereIn('status', ['declined', 'ended']),
            'advises' => (bool) $viewer->profile?->advises,
            'filtered' => $this->search !== '' || $this->field !== '',
        ])->title(__('Relatives who guide'));
    }
}
