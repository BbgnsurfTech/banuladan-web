<?php

namespace App\Livewire\Admin;

use App\Models\Person;
use App\Support\Assistant;
use App\Support\FrontPage;
use InvalidArgumentException;
use Livewire\Component;
use RuntimeException;

/** The family's own words on the front page, in each language. */
class FrontPageEditor extends Component
{
    use ForAdmins;

    /** @var array<string, array<string, string>> text by name and language */
    public array $texts = [];

    /** @var array<int, array{title: array<string, string>, text: array<string, string>}> */
    public array $story = [];

    public bool $names = false;

    public ?int $founder = null;

    /** The language being written now. */
    public string $lang = 'en';

    public string $problem = '';

    public function mount(): void
    {
        $content = FrontPage::load()->content();
        foreach (FrontPage::TEXTS as $name) {
            $this->texts[$name] = $this->each($content[$name] ?? []);
        }
        $this->story = array_map(fn ($step) => ['title' => $this->each($step['title']), 'text' => $this->each($step['text'])], $content['story'] ?? []);
        $this->names = ($content['show_branch_names'] ?? false) === true;
        $this->founder = isset($content['founder']) ? Person::where('record_no', $content['founder'])->value('id') : null;
    }

    public function addStep(): void
    {
        abort_if(count($this->story) >= 20, 422);
        $this->story[] = ['title' => $this->each([]), 'text' => $this->each([])];
    }

    public function removeStep(int $at): void
    {
        unset($this->story[$at]);
        $this->story = array_values($this->story);
    }

    public function moveUp(int $at): void
    {
        if (isset($this->story[$at], $this->story[$at - 1])) {
            [$this->story[$at - 1], $this->story[$at]] = [$this->story[$at], $this->story[$at - 1]];
        }
    }

    /** Fills what is still empty in this language from the English. The administrator reads it before saving. */
    public function translate(): void
    {
        $this->problem = '';
        abort_unless($this->lang !== 'en' && array_key_exists($this->lang, config('family.locales')), 422);
        $missing = [];
        foreach ($this->texts as $name => $text) {
            $missing["texts.$name"] = blank($text[$this->lang]) ? $text['en'] : '';
        }
        foreach ($this->story as $at => $step) {
            foreach (['title', 'text'] as $part) {
                $missing["story.$at.$part"] = blank($step[$part][$this->lang]) ? $step[$part]['en'] : '';
            }
        }
        // Keys with dots would be read as paths, so they travel as numbers.
        $missing = array_filter($missing, 'filled');
        $keys = array_keys($missing);
        $sent = array_combine(array_map(fn ($i) => "t$i", array_keys($keys)), $missing) ?: [];

        try {
            foreach (Assistant::translate($sent, 'en', $this->lang) as $i => $text) {
                data_set($this, $keys[(int) substr($i, 1)].'.'.$this->lang, $text);
            }
            $this->done = $sent ? __('The empty texts are filled in. Read them well, and save when they are right.') : __('Nothing is empty in this language.');
        } catch (RuntimeException $e) {
            $this->problem = $e->getMessage();
        }
    }

    public function save(): void
    {
        $this->problem = '';
        $this->validate(['texts.*.*' => 'nullable|string|max:2000', 'story' => 'array|max:20', 'story.*.*.*' => 'nullable|string|max:4000', 'founder' => 'nullable|exists:people,id']);
        $content = ['show_branch_names' => $this->names];
        if ($this->founder) {
            $content['founder'] = Person::whereKey($this->founder)->value('record_no');
        }
        foreach (FrontPage::TEXTS as $name) {
            if ($text = $this->filled($this->texts[$name] ?? [])) {
                $content[$name] = $text;
            }
        }
        foreach ($this->story as $step) {
            $content['story'][] = ['title' => $this->filled($step['title']), 'text' => $this->filled($step['text'])];
        }

        try {
            FrontPage::save(json_encode($content, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            $this->done = __('Saved.');
        } catch (InvalidArgumentException) {
            $this->problem = __('Every text needs at least an English version.');
        }
    }

    private function each(array $text): array
    {
        return array_map(fn ($lang) => $text[$lang] ?? '', array_combine($all = array_keys(config('family.locales')), $all));
    }

    private function filled(array $text): array
    {
        return array_filter(array_map('trim', array_intersect_key($text, config('family.locales'))), 'filled');
    }

    public function render()
    {
        return view('livewire.admin.front-page', [
            'fields' => ['title' => __('Title'), 'intro' => __('Opening words'), 'caption' => __('Line under the towers'), 'count_note' => __('Note about the number of names'), 'story_title' => __('Title of the story'), 'story_intro' => __('Opening words of the story'), 'choose_intro' => __('Words above the branches')],
            'ai' => Assistant::ready(),
        ])->title(__('Front page'));
    }
}
