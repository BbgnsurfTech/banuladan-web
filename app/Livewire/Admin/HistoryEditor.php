<?php

namespace App\Livewire\Admin;

use App\Support\History;
use InvalidArgumentException;
use Livewire\Component;
use Livewire\WithFileUploads;

/** The history that opens every family book, in each language. */
class HistoryEditor extends Component
{
    use ForAdmins, WithFileUploads;

    /** @var array<string, array{title: string, note: string, text: string}> */
    public array $texts = [];

    public string $lang = '';

    public $file = null;

    public string $problem = '';

    public function mount(): void
    {
        $this->texts = History::load();
        $this->lang = app()->getLocale();
    }

    /** The file replaces the languages that it holds. */
    public function bringIn(): void
    {
        $this->problem = '';
        $this->validate(['file' => 'required|file|max:1024|extensions:json']);
        try {
            History::save(array_replace(History::load(), History::read((string) file_get_contents($this->file->getRealPath()))));
        } catch (InvalidArgumentException $e) {
            $this->problem = $e->getMessage();

            return;
        }
        $this->texts = History::load();
        $this->reset('file');
        $this->done = __('The history is in every family book now. Read it in each language.');
    }

    public function save(): void
    {
        $this->validate(array_combine(array_map(fn ($part) => "texts.*.$part", array_keys(History::PARTS)), array_map(fn ($most) => "nullable|string|max:$most", array_values(History::PARTS))));
        History::save(array_map(fn ($one) => array_map(fn ($part) => trim((string) ($one[$part] ?? '')), array_combine($parts = array_keys(History::PARTS), $parts)), array_intersect_key($this->texts, config('family.locales'))));
        $this->done = __('Saved.');
    }

    public function render()
    {
        return view('livewire.admin.history', ['missing' => array_keys(array_filter($this->texts, fn ($one) => blank($one['text'] ?? '')))])->title(__('History in the book'));
    }
}
