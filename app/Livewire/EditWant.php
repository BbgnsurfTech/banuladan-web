<?php

namespace App\Livewire;

use App\Enums\Note;
use App\Enums\Trade;
use App\Livewire\Concerns\InWants;
use App\Livewire\Concerns\KeepsDraft;
use App\Livewire\Concerns\SlowsDown;
use App\Livewire\Concerns\Tells;
use App\Models\Want;
use App\Support\Matches;
use App\Support\Push;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/** A member asks the whole family for something. While they write, the page shows who may already have it. */
class EditWant extends Component
{
    use InWants, KeepsDraft, SlowsDown, Tells;

    /** So many sellers hear about it. */
    private const TOLD = 20;

    #[Locked]
    public ?Want $want = null;

    /** @var array<string, ?string> */
    public array $about = ['title' => '', 'trade' => '', 'about' => '', 'town' => '', 'ends_on' => ''];

    /** What was typed in the search of the market. */
    #[Url]
    public string $what = '';

    #[Locked]
    public string $start = '';

    public function mount(): void
    {
        if ($this->want?->exists) {
            abort_unless($this->want->belongsToViewer(auth()->user()), 404);
            $this->about = [...array_map(strval(...), $this->want->only('title', 'about', 'town')), 'trade' => $this->want->trade->value, 'ends_on' => (string) $this->want->ends_on?->format('Y-m-d')];
        } else {
            $this->want = null;
            $this->about['town'] = (string) auth()->user()->profile?->town;
        }
        $this->start = $this->now();
        $this->openDraft();
        if (! $this->want && trim($this->what) !== '') {
            $this->about['title'] = mb_substr(trim($this->what), 0, 120);
        }
    }

    private function now(): string
    {
        return md5(json_encode(array_map(strval(...), $this->about)));
    }

    /** Only a new one is kept as a draft. A change is short. */
    protected function draftForm(): ?string
    {
        return $this->want ? null : 'want-new';
    }

    protected function draftData(): ?array
    {
        return $this->now() !== $this->start ? $this->only('about') : null;
    }

    protected function useDraft(array $data): void
    {
        $this->about = [...$this->about, ...array_intersect_key($data['about'] ?? [], $this->about)];
    }

    protected function startOver(): void
    {
        $this->reset('about', 'what');
        $this->start = $this->now();
    }

    protected function afterDraft()
    {
        $this->sayNext($this->keptWords());

        return $this->redirectRoute('market.wanted', navigate: true);
    }

    public function save()
    {
        $viewer = auth()->user();
        $this->about = array_map(fn ($value) => trim((string) $value), $this->about);
        $data = $this->validate([
            'about.title' => 'required|string|max:120',
            'about.trade' => ['required', Rule::enum(Trade::class)],
            'about.about' => 'nullable|string|max:1500',
            'about.town' => 'nullable|string|max:80',
            'about.ends_on' => ['nullable', 'date_format:Y-m-d', ...$this->want ? [] : ['after_or_equal:'.now(config('family.timezone'))->format('Y-m-d')]],
        ], ['about.ends_on.after_or_equal' => __('This day is already over.')])['about'];
        $data = array_map(fn ($value) => $value === '' ? null : $value, $data);

        if ($this->want) {
            $this->want->update($data);
            $this->sayNext(__('Saved.'));
        } else {
            if (Want::shown()->where('user_id', $viewer->id)->count() >= Want::PER_MEMBER) {
                throw ValidationException::withMessages(['about.title' => __('You are already looking for :count things. Close one of them first.', ['count' => Want::PER_MEMBER])]);
            }
            $this->slowDown('want-'.$viewer->id, 20, 'about.title');
            $this->forgetDraft();
            $this->want = Want::create([...$data, 'user_id' => $viewer->id]);
            $this->tellSellers();
            $this->sayNext(__('The family can see it now. You hear about it when someone makes an offer.'));
        }

        return $this->redirectRoute('market.wanted.show', $this->want, navigate: true);
    }

    /** On their phones only: an email to everyone who sells something would use up what a shared server may send. */
    private function tellSellers(): void
    {
        $sellers = Matches::shops($this->want->title, $this->want->trade, auth()->user(), self::TOLD)->pluck('user')->unique('id');
        if (config('family.notify.market') && $sellers->isNotEmpty()) {
            rescue(fn () => Push::tell($sellers, Note::Mine, fn () => __('A relative is looking for something that you may sell or do'), route('market.wanted.show', $this->want)));
        }
    }

    public function render()
    {
        $viewer = auth()->user();
        $shops = Matches::shops((string) $this->about['title'], null, $viewer);

        return view('livewire.edit-want', [
            'shops' => $shops,
            'talents' => Matches::talents((string) $this->about['title'], $viewer)->whereNotIn('user_id', $shops->pluck('user_id')),
        ])->title($this->want ? __('Change what I am looking for') : __('Ask the family for something'));
    }
}
