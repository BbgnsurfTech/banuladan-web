<?php

namespace App\Livewire\Admin;

use App\Models\RecordQuestion;
use App\Support\QuestionList;
use InvalidArgumentException;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Brings a list of questions about the record in. They are answered and settled in the records office. */
class Questions extends Component
{
    use ForAdmins, WithFileUploads;

    public $file = null;

    /** @var array{ok: bool, errors: string[], new: int, known: int, settled: int}|null */
    public ?array $result = null;

    public string $problem = '';

    public function updated(): void
    {
        $this->reset('result', 'problem', 'done');
    }

    public function check(): void
    {
        $this->look();
    }

    public function apply(): void
    {
        if ($list = $this->look()) {
            $this->done = __('Done: :count questions are in the records office.', ['count' => $list->run()]);
            $this->reset('file', 'result');
        }
    }

    private function look(): ?QuestionList
    {
        $this->reset('result', 'problem', 'done');
        $this->validate(['file' => 'required|file|max:5120|extensions:csv,txt']);
        $list = new QuestionList($this->file->getRealPath());

        try {
            $ok = $list->check();
        } catch (InvalidArgumentException $e) {
            $this->problem = $e->getMessage();

            return null;
        }
        $this->result = ['ok' => $ok, 'errors' => array_slice($list->errors, 0, 50), 'new' => $list->new, 'known' => $list->known, 'settled' => $list->settled];

        return $ok ? $list : null;
    }

    public function render()
    {
        return view('livewire.admin.questions', [
            'open' => RecordQuestion::whereNull('settled_at')->count(),
            'answered' => RecordQuestion::whereNull('settled_at')->whereHas('answers')->count(),
            'closed' => RecordQuestion::whereNotNull('settled_at')->count(),
        ])->title(__('Questions about the record'));
    }
}
