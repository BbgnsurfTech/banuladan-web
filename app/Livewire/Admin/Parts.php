<?php

namespace App\Livewire\Admin;

use App\Support\Voices;
use Illuminate\Support\Number;
use Livewire\Component;

/** The parts of the site that an administrator can switch on and off. */
class Parts extends Component
{
    use ForAdmins;

    public bool $news = true;

    public bool $voices = true;

    public string $voices_size = '';

    public string $voices_space = '';

    public bool $market = true;

    public bool $wants = true;

    public bool $joint_buys = true;

    public bool $ideas = true;

    public bool $fund = false;

    public string $currency = '';

    public bool $directory = true;

    public bool $employment = true;

    public bool $opportunities = true;

    public bool $office = true;

    public bool $through = true;

    public bool $tree_export = true;

    private const SWITCHES = ['news', 'voices', 'market', 'wants', 'joint_buys', 'ideas', 'fund', 'directory', 'employment', 'opportunities', 'office', 'through', 'tree_export'];

    public function mount(): void
    {
        foreach (self::SWITCHES as $part) {
            $this->$part = (bool) config("family.$part");
        }
        $this->fill(['voices_size' => (string) config('family.voices_size'), 'voices_space' => (string) config('family.voices_space'), 'currency' => (string) config('family.currency')]);
    }

    public function save(): void
    {
        $this->validate(array_fill_keys(self::SWITCHES, 'boolean') + [
            'voices_size' => 'required|integer|between:1,200',
            'voices_space' => 'required|integer|between:10,100000',
            'currency' => 'required|string|max:5',
        ]);
        $values = ['family.voices_size' => (int) $this->voices_size, 'family.voices_space' => (int) $this->voices_space, 'family.currency' => trim($this->currency)];
        foreach (self::SWITCHES as $part) {
            $values["family.$part"] = $this->$part;
        }
        $this->keep($values);
    }

    public function render()
    {
        return view('livewire.admin.parts', ['used' => Number::fileSize(Voices::used(), 1)])->title(__('Parts of the site'));
    }
}
