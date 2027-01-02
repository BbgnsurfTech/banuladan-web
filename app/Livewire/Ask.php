<?php

namespace App\Livewire;

use App\Livewire\Concerns\Tells;
use App\Models\Person;
use App\Models\Talk;
use App\Models\TalkTurn;
use App\Support\Answerer;
use App\Support\Assistant;
use App\Support\Kinship;
use App\Support\SpokenQuestion;
use App\Support\Voices;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use RuntimeException;

/** Questions about the family in the member's own words. Each conversation is kept for the member alone, see Talk. */
class Ask extends Component
{
    use Tells;

    /** Earlier questions that go along with a new one, so that "and her mother?" is understood. */
    private const REMEMBERED = 3;

    private const KEPT = 30;

    /** Earlier conversations in the list. */
    private const LISTED = 200;

    /** It stands in the window that opens over another page, see resources/views/components/helper.blade.php. */
    #[Locked]
    public bool $panel = false;

    public string $question = '';

    /** @var list<array{question: string, answer: string, people: int[], pairs: list<array{int, int}>, named: int[], alone: bool, at: string}> "at" is when it was answered */
    #[Locked]
    public array $turns = [];

    /** The saved conversation on the page. */
    #[Locked]
    public ?int $talk = null;

    /** The place in $turns of an earlier answer to what was asked again just now. It cost nothing. */
    #[Locked]
    public ?int $found = null;

    /** The words in the box were spoken, and the member has not sent them yet. */
    #[Locked]
    public bool $spoken = false;

    public string $problem = '';

    /** Stands in the window until someone opens it and the chat itself arrives. */
    public function placeholder(): string
    {
        return '<div class="grid flex-1 place-items-center"><span class="chat-dots"><i></i><i></i><i></i></span></div>';
    }

    public function boot(): void
    {
        abort_unless(Answerer::open(), 404);
    }

    /** What was spoken is here as an upload. It becomes words in the box, which the member reads and sends. The sound is deleted. */
    public function hear(string $token): void
    {
        $user = auth()->user();
        abort_unless(Assistant::hears() && Voices::has($user->id, $token), 404);
        $file = Voices::part($user->id, $token);
        $sound = filesize($file) <= (SpokenQuestion::LONGEST + 5) * 32000 ? (string) file_get_contents($file) : '';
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
            $words = SpokenQuestion::write($sound);
        } catch (RuntimeException $e) {
            $this->problem = Answerer::failed($user, $e).' '.__('You can also type it.');

            return;
        }
        if ($words === '') {
            $this->problem = __(':helper could not understand the words. Try again in a quiet place, or type it.', ['helper' => Assistant::name()]);

            return;
        }
        $this->resetValidation();
        // Someone can speak again to add something.
        $this->question = mb_substr(trim(trim($this->question).' '.$words), 0, 1000);
        $this->spoken = true;
    }

    /**
     * The page shows the question at once, and then calls step() until there is an answer. The same question as before opens
     * the answer from then instead, without the AI.
     *
     * @param  ?int  $again  the place in $turns of a question that the member wants answered anew
     * @return bool|string "earlier" when there is an answer already
     */
    public function ask(?int $again = null): bool|string
    {
        $old = $again === null ? null : ($this->turns[$again] ?? null);
        $this->question = $old['question'] ?? $this->question;
        $this->question = trim($this->question);
        $this->validate(['question' => 'required|string|max:1000'], ['question.required' => __('Write your question first.')]);
        $this->found = null;
        if (! $old && ($turn = TalkTurn::earlier(auth()->user(), $this->question, $this->talk)) && $this->load($turn->talk_id, $turn->id)) {
            [$this->question, $this->spoken] = ['', false];

            return 'earlier';
        }
        if (! Answerer::spend(auth()->user())) {
            $this->addError('question', Answerer::full() ? __('The family has used :helper as often as it can for one day. Please come back tomorrow. You can still read your earlier conversations.', ['helper' => Assistant::name()]) : __('You have asked as many questions as you can for one day. Please come back tomorrow.'));

            return false;
        }
        $this->spoken = false;
        // What was found stays on the server.
        $before = $old && $old['alone'] ? [] : $this->before($this->question);
        Cache::put($this->place(), Answerer::start($this->question, $before), 900);

        return true;
    }

    /** @return array{more: bool, answered: bool, seen: list<string>} "seen" is what was just found, in words for the member */
    public function step(): array
    {
        // Taken out, so that a second click cannot pay for the same step twice.
        $state = Cache::pull($this->place());
        if (! $state) {
            $this->problem = __('This took too long. Please ask again.');

            return ['more' => false, 'answered' => false, 'seen' => []];
        }

        try {
            $state = Answerer::step(auth()->user(), $state);
        } catch (RuntimeException $e) {
            $this->problem = Answerer::failed(auth()->user(), $e);

            return ['more' => false, 'answered' => false, 'seen' => []];
        }
        if (! isset($state['answer'])) {
            Cache::put($this->place(), $state, 900);

            return ['more' => true, 'answered' => false, 'seen' => $this->seen($state)];
        }
        $turn = [
            'question' => $state['question'], 'answer' => $state['answer'], 'people' => $state['people'], 'pairs' => array_values($state['pairs']),
            'named' => array_values($state['named']), 'alone' => ! $state['before'],
        ];
        $this->save($turn);
        $this->turns = array_slice([...$this->turns, $turn + ['at' => now()->toIso8601String()]], -self::KEPT);
        $this->question = '';

        return ['more' => false, 'answered' => true, 'seen' => []];
    }

    /** Opens an earlier conversation, to read it or to go on with it. */
    public function open(int $talk): void
    {
        $this->clear();
        if (! $this->load($talk)) {
            $this->problem = __('This conversation is no longer here.');
        }
    }

    public function drop(int $talk): void
    {
        Talk::where('user_id', auth()->id())->whereKey($talk)->delete();
        if ($this->talk === $talk) {
            $this->clear();
        }
    }

    public function dropAll(): void
    {
        Talk::where('user_id', auth()->id())->delete();
        $this->clear();
        $this->say(__('Your conversations are deleted.'));
    }

    private function load(int $id, ?int $found = null): bool
    {
        $talk = Talk::where('user_id', auth()->id())->find($id);
        // The newest ones, or those from the wanted answer on.
        $turns = ($found ? $talk?->turns()->where('id', '>=', $found)->limit(self::KEPT)->get() : $talk?->turns()->reorder()->latest('id')->limit(self::KEPT)->get()->reverse()->values()) ?? collect();
        if ($turns->isEmpty()) {
            return false;
        }
        $this->talk = $talk->id;
        $this->turns = $turns->map(fn (TalkTurn $turn) => $turn->only('question', 'answer', 'people', 'pairs', 'named', 'alone') + ['at' => $turn->created_at->toIso8601String()])->all();
        $this->found = $found ? 0 : null;

        return true;
    }

    /** @param array{question: string, answer: string, people: int[], pairs: array, named: int[], alone: bool} $turn */
    private function save(array $turn): void
    {
        if (! Talk::kept()) {
            return;
        }
        $talk = $this->talk ? Talk::where('user_id', auth()->id())->find($this->talk) : null;
        $talk ??= Talk::create(['user_id' => auth()->id(), 'title' => Str::limit((string) preg_replace('/\s+/u', ' ', $turn['question']), 110, '…')]);
        $talk->turns()->create($turn + ['same' => TalkTurn::same($turn['question']), 'locale' => app()->getLocale()]);
        $talk->touch();
        $this->talk = $talk->id;
    }

    private function place(): string
    {
        return 'asked|'.auth()->id().'|'.$this->getId();
    }

    /** @return list<string> */
    private function seen(array $state): array
    {
        $names = Person::findMany($state['met'])->reject->concealed()->map->displayName()->unique()->take(4)->implode(', ');
        $seen = [];
        foreach ($state['now'] as $kind) {
            $seen[] = match ($kind) {
                'find', 'person', 'me' => $names !== '' ? __('Found in the record: :names', ['names' => $names]) : ($kind === 'find' ? __('Looked up the names in the record') : null),
                'relationship' => __('Worked out how they are related'),
                'history' => __('Read the history of the family'),
                'questions' => __('Looked at what is not settled yet'),
                default => null,
            };
        }

        return array_values(array_unique(array_filter($seen)));
    }

    public function clear(): void
    {
        $this->reset('turns', 'question', 'spoken', 'talk', 'found');
        Cache::forget($this->place());
        $this->resetValidation();
    }

    /** @return list<array{question: string, answer: string, people: array<int, string>}> */
    private function before(string $question): array
    {
        // An earlier answer to the same question would only be said again, and a name that was hidden since stays here.
        $closed = TalkTurn::closed(array_column($this->turns, 'named'));
        $turns = array_filter($this->turns, fn (array $turn, int $at) => ! $closed[$at] && TalkTurn::same($turn['question']) !== TalkTurn::same($question), ARRAY_FILTER_USE_BOTH);
        $turns = array_slice($turns, -self::REMEMBERED);
        $people = Person::where('name_hidden', false)->findMany(array_merge([], ...array_column($turns, 'people')))->keyBy('id');

        return array_map(fn (array $turn) => [
            'question' => $turn['question'], 'answer' => $turn['answer'],
            'people' => $people->only($turn['people'])->pluck('name', 'record_no')->all(),
        ], $turns);
    }

    public function render(Kinship $kinship)
    {
        $pairs = array_merge([], ...array_column($this->turns, 'pairs'));

        return view('livewire.ask', [
            'closed' => TalkTurn::closed(array_column($this->turns, 'named')),
            'talks' => Talk::where('user_id', auth()->id())->latest('updated_at')->latest('id')->limit(self::LISTED)->get(),
            'keep' => (int) config('family.ask_keep'),
            'people' => Person::with('parents')->findMany([...array_merge([], ...array_column($this->turns, 'people')), ...array_merge([], ...$pairs)])->keyBy('id'),
            'kinship' => $kinship,
            'service' => config('family.ai.providers.'.(Assistant::service()['provider'] ?? '').'.name'),
            'hears' => Assistant::hears(),
            'examples' => [...(auth()->user()->person_id ? [__('Who are my grandparents?')] : []), __('How did our family begin?'), __('What is not clear yet in the family record?')],
        ])->title(__('Ask about the family'));
    }
}
