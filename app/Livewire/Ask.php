<?php

namespace App\Livewire;

use App\Livewire\Concerns\Tells;
use App\Models\Person;
use App\Support\Answerer;
use App\Support\Assistant;
use App\Support\Kinship;
use App\Support\SpokenQuestion;
use App\Support\Voices;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Locked;
use Livewire\Component;
use RuntimeException;

/** Questions about the family in the member's own words. The conversation is only on this page and is gone when it closes. */
class Ask extends Component
{
    use Tells;

    /** Earlier questions that go along with a new one, so that "and her mother?" is understood. */
    private const REMEMBERED = 3;

    private const KEPT = 20;

    /** It stands in the window that opens over another page, see resources/views/components/helper.blade.php. */
    #[Locked]
    public bool $panel = false;

    public string $question = '';

    /** @var list<array{question: string, answer: string, people: int[], pairs: list<array{int, int}>}> */
    #[Locked]
    public array $turns = [];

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

    /** The page shows the question at once, and then calls step() until there is an answer. */
    public function ask(): bool
    {
        $this->question = trim($this->question);
        $this->validate(['question' => 'required|string|max:1000'], ['question.required' => __('Write your question first.')]);
        if (! Answerer::spend(auth()->user())) {
            $this->addError('question', __('You have asked as many questions as you can for one day. Please come back tomorrow.'));

            return false;
        }
        $this->spoken = false;
        // What was found stays on the server.
        Cache::put($this->place(), Answerer::start($this->question, $this->before()), 900);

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
        $this->turns = array_slice([...$this->turns, [
            'question' => $state['question'], 'answer' => $state['answer'], 'people' => $state['people'], 'pairs' => array_values($state['pairs']),
        ]], -self::KEPT);
        $this->question = '';

        return ['more' => false, 'answered' => true, 'seen' => []];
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
        $this->reset('turns', 'question', 'spoken');
        Cache::forget($this->place());
        $this->resetValidation();
    }

    /** @return list<array{question: string, answer: string, people: array<int, string>}> */
    private function before(): array
    {
        $turns = array_slice($this->turns, -self::REMEMBERED);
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
            'people' => Person::with('parents')->findMany([...array_merge([], ...array_column($this->turns, 'people')), ...array_merge([], ...$pairs)])->keyBy('id'),
            'kinship' => $kinship,
            'service' => config('family.ai.providers.'.(Assistant::service()['provider'] ?? '').'.name'),
            'hears' => Assistant::hears(),
            'examples' => [...(auth()->user()->person_id ? [__('Who are my grandparents?')] : []), __('How did our family begin?'), __('What is not clear yet in the family record?')],
        ])->title(__('Ask about the family'));
    }
}
