<?php

namespace App\Livewire\Admin;

use App\Enums\CreditPart;
use App\Models\Credit;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Who stands on the page Credits. The names of real people are typed or brought in here, never in the code. */
class CreditsEditor extends Component
{
    use ForAdmins, WithFileUploads;

    /** Whether visitors may read the page. */
    public bool $open = true;

    /** The credit that is being changed, or null for a new one. */
    public ?int $editing = null;

    public string $part = 'book';

    public string $name = '';

    /** @var array<string, string> what they did, by language */
    public array $did = [];

    public $file = null;

    public string $problem = '';

    public function mount(): void
    {
        $this->open = (bool) config('family.credits_open');
        $this->startOver();
    }

    public function updatedOpen(): void
    {
        $this->keep(['family.credits_open' => $this->open]);
    }

    public function edit(int $id): void
    {
        $credit = Credit::findOrFail($id);
        $this->startOver();
        $this->editing = $id;
        $this->part = $credit->part->value;
        $this->name = $credit->name;
        $this->did = array_replace($this->did, $credit->did ?? []);
    }

    public function startOver(): void
    {
        $this->resetValidation();
        $this->reset('editing', 'part', 'name', 'problem');
        $this->did = array_map(fn () => '', config('family.locales'));
    }

    public function save(): void
    {
        $this->name = trim($this->name);
        $this->validate(['part' => ['required', Rule::enum(CreditPart::class)], 'name' => 'required|string|max:'.Credit::NAME, 'did.*' => 'nullable|string|max:'.Credit::DID]);
        $credit = $this->editing ? Credit::findOrFail($this->editing) : new Credit;
        $credit->fill(['part' => $this->part, 'name' => $this->name, 'did' => Credit::tidy($this->did)])->save();
        $part = $this->part;
        $this->startOver();
        $this->part = $part; // the next one is often of the same part
        $this->done = __('Saved.');
    }

    public function move(int $id, bool $up): void
    {
        Credit::findOrFail($id)->move($up);
    }

    public function remove(int $id): void
    {
        Credit::findOrFail($id)->delete();
        if ($this->editing === $id) {
            $this->startOver();
        }
        $this->done = __('Deleted.');
    }

    public function bringIn(): void
    {
        $this->problem = '';
        $this->validate(['file' => 'required|file|max:1024|extensions:json']);
        try {
            $count = Credit::bringIn((string) file_get_contents($this->file->getRealPath()));
        } catch (InvalidArgumentException $e) {
            $this->problem = $e->getMessage();

            return;
        }
        $this->startOver();
        $this->reset('file');
        $this->done = __('Done. Names from the file: :count', ['count' => $count]);
    }

    public function render()
    {
        return view('livewire.admin.credits', ['parts' => Credit::byPart(), 'labels' => collect(CreditPart::cases())->mapWithKeys(fn (CreditPart $part) => [$part->value => $part->label()])->all()])->title(__('Credits'));
    }
}
