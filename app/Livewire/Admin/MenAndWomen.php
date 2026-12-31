<?php

namespace App\Livewire\Admin;

use App\Models\User;
use App\Support\Backup;
use App\Support\SexList;
use InvalidArgumentException;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Marks many people as men or women at once, and takes such a list back. The people behind it are never overwritten: see SexList. */
class MenAndWomen extends Component
{
    use ForAdmins, WithFileUploads;

    public $file = null;

    /** @var array{ok: bool, errors: string[], men: int, women: int, correct: array, left: array, same: int}|null */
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
        if (! $list = $this->look()) {
            return;
        }
        if ($list->fill || $list->correct) {
            Backup::make('manual');
        }
        $this->done = __('Done: :count people marked.', ['count' => $list->run()]);
        $this->reset('file', 'result');
    }

    public function takeBack(string $key): void
    {
        $this->reset('result', 'problem', 'done');

        try {
            $this->done = __('Taken back for :count people.', ['count' => SexList::takeBack($key)]);
        } catch (InvalidArgumentException) {
            abort(404);
        }
    }

    private function look(): ?SexList
    {
        $this->reset('result', 'problem', 'done');
        $this->validate(['file' => 'required|file|max:10240|extensions:csv,txt']);
        $list = new SexList($this->file->getRealPath());

        try {
            $ok = $list->check();
        } catch (InvalidArgumentException $e) {
            $this->problem = $e->getMessage();

            return null;
        }
        $sexes = array_count_values(array_column($list->fill, 'sex'));
        $this->result = [
            'ok' => $ok, 'errors' => array_slice($list->errors, 0, 50), 'men' => $sexes['m'] ?? 0, 'women' => $sexes['f'] ?? 0, 'same' => $list->same, 'left' => $list->left,
            'correct' => array_map(fn ($one) => ['name' => $one['person']->displayName(), 'sex' => $one['sex']], $list->correct),
        ];

        return $ok ? $list : null;
    }

    public function render()
    {
        $used = SexList::used();

        return view('livewire.admin.men-and-women', ['used' => $used, 'who' => User::whereKey($used->pluck('user_id')->filter()->all())->pluck('name', 'id')])->title(__('Men and women'));
    }
}
