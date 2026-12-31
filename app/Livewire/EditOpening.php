<?php

namespace App\Livewire;

use App\Enums\Chance;
use App\Enums\Field;
use App\Livewire\Concerns\InOpportunities;
use App\Livewire\Concerns\KeepsDraft;
use App\Livewire\Concerns\SlowsDown;
use App\Livewire\Concerns\Tells;
use App\Models\Opening;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class EditOpening extends Component
{
    use InOpportunities, KeepsDraft, SlowsDown, Tells;

    #[Locked]
    public ?Opening $opening = null;

    /** @var array<string, ?string> */
    public array $about = ['kind' => '', 'title' => '', 'host' => '', 'town' => '', 'field' => '', 'about' => '', 'link' => '', 'closes_on' => ''];

    /** The form as it is saved, to see whether it was changed. */
    #[Locked]
    public string $start = '';

    public function mount(): void
    {
        if ($this->opening?->exists) {
            abort_unless($this->opening->belongsToViewer(auth()->user()), 404);
            $this->about = [...array_map(strval(...), $this->opening->only('title', 'host', 'town', 'about', 'link')), 'kind' => $this->opening->kind->value, 'field' => (string) $this->opening->field?->value, 'closes_on' => (string) $this->opening->closes_on?->format('Y-m-d')];
        } else {
            $this->opening = null;
        }
        $this->start = $this->now();
        $this->openDraft();
    }

    private function now(): string
    {
        return md5(json_encode(array_map(strval(...), $this->about)));
    }

    /** Only a new one is kept as a draft. A change is short. */
    protected function draftForm(): ?string
    {
        return $this->opening ? null : 'opening-new';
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
        $this->reset('about');
        $this->start = $this->now();
    }

    protected function afterDraft()
    {
        $this->sayNext($this->keptWords());

        return $this->redirectRoute('opportunities', navigate: true);
    }

    public function save()
    {
        $this->about = array_map(fn ($value) => trim((string) $value), $this->about);
        // People copy an address without its beginning.
        if (preg_match('/^[\w-]+(\.[\w-]+)+(\/\S*)?$/', $this->about['link'])) {
            $this->about['link'] = 'https://'.$this->about['link'];
        }
        $data = $this->validate([
            'about.kind' => ['required', Rule::enum(Chance::class)],
            'about.title' => 'required|string|max:120',
            'about.host' => 'nullable|string|max:120',
            'about.town' => 'nullable|string|max:80',
            'about.field' => ['nullable', Rule::enum(Field::class)],
            'about.about' => 'required|string|max:3000',
            'about.link' => 'nullable|url:http,https|max:500',
            'about.closes_on' => ['nullable', 'date_format:Y-m-d', ...$this->opening ? [] : ['after_or_equal:'.now(config('family.timezone'))->format('Y-m-d')]],
        ], ['about.closes_on.after_or_equal' => __('This day is already over.'), 'about.link.url' => __('Copy the whole address, for example https://example.org/apply')])['about'];
        $data = array_map(fn ($value) => $value === '' ? null : $value, $data);

        if ($this->opening) {
            $this->opening->update($data);
        } else {
            $this->slowDown('opening-'.auth()->id(), 20, 'about.title');
            $this->forgetDraft();
            $this->opening = Opening::create([...$data, 'user_id' => auth()->id()]);
        }
        $this->sayNext(__('Relatives can see it now.'));

        return $this->redirectRoute('opportunities.show', $this->opening, navigate: true);
    }

    public function render()
    {
        return view('livewire.edit-opening')->title($this->opening ? __('Change this opportunity') : __('Share an opportunity'));
    }
}
