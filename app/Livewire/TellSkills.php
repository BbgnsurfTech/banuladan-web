<?php

namespace App\Livewire;

use App\Enums\Audience;
use App\Livewire\Concerns\InDirectory;
use App\Livewire\Concerns\KeepsDraft;
use App\Livewire\Concerns\Tells;
use App\Models\Talent;
use App\Support\Answerer;
use App\Support\Assistant;
use App\Support\SkillHelp;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use RuntimeException;

/** Lets a member tell in their own words what they do. The AI makes entries of it, and only what the member keeps is saved. */
class TellSkills extends Component
{
    use InDirectory, KeepsDraft, Tells;

    public string $words = '';

    /** @var array<string, array> what the AI made of the words */
    #[Locked]
    public array $entries = [];

    /** @var array<string, bool> */
    public array $keep = [];

    public string $audience = Audience::Members->value;

    public string $problem = '';

    public function mount(): void
    {
        $this->openDraft();
    }

    protected function draftForm(): ?string
    {
        return 'work-words';
    }

    protected function draftData(): ?array
    {
        return trim($this->words) === '' && ! $this->entries ? null : $this->only('words', 'entries', 'keep', 'audience');
    }

    protected function useDraft(array $data): void
    {
        $this->fill(array_intersect_key($data, array_flip(['words', 'entries', 'keep', 'audience'])));
    }

    protected function startOver(): void
    {
        $this->reset('words', 'entries', 'keep', 'audience');
    }

    protected function keptWords(): string
    {
        return __('Kept as a draft. It is here when you come back.');
    }

    public function read(): void
    {
        $user = auth()->user();
        abort_unless(Answerer::open() && $user->person_id, 404);
        $this->words = trim($this->words);
        $this->validate(['words' => 'required|string|max:2000'], ['words.required' => __('Write something about yourself first.')]);
        if (! Answerer::spend($user)) {
            throw ValidationException::withMessages(['words' => __('You have used :helper as often as you can for one day. Please come back tomorrow.', ['helper' => Assistant::name()])]);
        }

        try {
            $found = SkillHelp::entries($this->words);
        } catch (RuntimeException $e) {
            $this->problem = Answerer::failed($user, $e);

            return;
        }
        $have = $user->talents()->get()->map(fn (Talent $talent) => $this->sameness($talent))->all();
        $new = array_filter($found, fn (array $entry) => ! in_array($this->sameness(new Talent($entry)), $have, true));
        if (! $new) {
            throw ValidationException::withMessages(['words' => $found ? __('All of this is already on your page.') : __(':helper found no work, education or skill in these words. Write a little more.', ['helper' => Assistant::name()])]);
        }
        $this->entries = [];
        foreach ($new as $entry) {
            $this->entries['e'.bin2hex(random_bytes(4))] = $entry;
        }
        // An education needs its level first, so that one starts without the mark.
        $this->keep = array_map(fn (array $entry) => $this->complete($entry), $this->entries);
        $this->storeDraft();
    }

    private function sameness(Talent $talent): string
    {
        return implode('|', [$talent->kind, Talent::key($talent->name), $talent->kind === 'skill' ? '' : Talent::key((string) $talent->place)]);
    }

    private function complete(array $entry): bool
    {
        return $entry['kind'] !== 'education' || $entry['level'];
    }

    /** One entry goes to the form of My page, to be corrected there before it is saved. */
    public function correct(string $key): void
    {
        abort_unless(isset($this->entries[$key]), 404);
        $this->dispatch('open-entry', entry: $this->entries[$key] + ['audience' => $this->audience])->to(MyWork::class);
        $this->drop($key);
        $this->storeDraft();
    }

    private function drop(string $key): void
    {
        unset($this->entries[$key], $this->keep[$key]);
        if (! $this->entries) {
            $this->reset('words');
        }
    }

    public function add(): void
    {
        $user = auth()->user();
        abort_unless($user->person_id, 403);
        $this->validate(['audience' => ['required', Rule::enum(Audience::class)]]);
        $chosen = array_filter($this->entries, fn (array $entry, string $key) => ($this->keep[$key] ?? false) && $this->complete($entry), ARRAY_FILTER_USE_BOTH);
        if (! $chosen) {
            throw ValidationException::withMessages(['keep' => __('Mark at least one line.')]);
        }
        if ($user->talents()->count() + count($chosen) > Talent::PER_MEMBER) {
            throw ValidationException::withMessages(['keep' => __('There is room for :count entries.', ['count' => Talent::PER_MEMBER])]);
        }
        foreach ($chosen as $key => $entry) {
            Talent::create($entry + ['user_id' => $user->id, 'audience' => $this->audience]);
            $this->drop($key);
        }
        // What was not marked is not wanted, except an education that still needs its level.
        foreach (array_filter($this->entries, $this->complete(...)) as $key => $entry) {
            $this->drop($key);
        }
        $this->storeDraft();
        $this->dispatch('talents-added')->to(MyWork::class);
        $this->say(__('Saved.'));
    }

    /** @return Collection<string, Talent> the entries as they will look on the page */
    private function shown(): Collection
    {
        return collect($this->entries)->map(fn (array $entry) => new Talent($entry));
    }

    public function render()
    {
        return view('livewire.tell-skills', [
            'shown' => $this->shown(),
            'service' => config('family.ai.providers.'.(Assistant::service()['provider'] ?? '').'.name'),
        ]);
    }
}
