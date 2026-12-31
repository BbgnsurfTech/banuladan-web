<?php

namespace App\Livewire;

use App\Livewire\Concerns\Tells;
use App\Models\Person;
use App\Support\Answerer;
use App\Support\Assistant;
use App\Support\Kinship;
use Illuminate\Support\Facades\RateLimiter;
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

    public string $question = '';

    /** @var list<array{question: string, answer: string, people: int[], pairs: list<array{int, int}>}> */
    #[Locked]
    public array $turns = [];

    public string $problem = '';

    public function boot(): void
    {
        abort_unless(Answerer::open(), 404);
    }

    public function ask(): void
    {
        $this->question = trim($this->question);
        $this->validate(['question' => 'required|string|max:1000'], ['question.required' => __('Write your question first.')]);
        $key = 'ask|'.auth()->id();
        if (RateLimiter::tooManyAttempts($key, (int) config('family.ask_limit'))) {
            $this->addError('question', __('You have asked as many questions as you can for one day. Please come back tomorrow.'));

            return;
        }
        RateLimiter::hit($key, 86400);

        try {
            $answer = Answerer::answer(auth()->user(), $this->question, $this->before());
        } catch (RuntimeException $e) {
            RateLimiter::decrement($key, 86400);
            report($e);
            // What is wrong with the key or the account is for the administrator.
            $this->problem = auth()->user()->isAdmin() ? $e->getMessage() : __('The question could not be answered now. Please try again later.');

            return;
        }
        $this->turns = array_slice([...$this->turns, ['question' => $this->question] + $answer], -self::KEPT);
        $this->question = '';
        $this->dispatch('answered');
    }

    public function clear(): void
    {
        $this->reset('turns', 'question');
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
            'examples' => [...(auth()->user()->person_id ? [__('Who are my grandparents?')] : []), __('How did our family begin?'), __('What is not clear yet in the family record?')],
        ])->title(__('Ask about the family'));
    }
}
