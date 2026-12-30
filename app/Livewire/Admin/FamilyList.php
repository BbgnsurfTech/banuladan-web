<?php

namespace App\Livewire\Admin;

use App\Support\Backup;
use App\Support\FamilyImport;
use InvalidArgumentException;
use Livewire\Component;
use Livewire\WithFileUploads;

/** The same import as "php artisan family:import". The file is checked first, and copied to a backup before anything changes. */
class FamilyList extends Component
{
    use ForAdmins, WithFileUploads;

    public $file = null;

    public bool $update = false;

    /** @var array{ok: bool, added: int, errors: string[], differences: string[]}|null */
    public ?array $result = null;

    public string $problem = '';

    public function updated(): void
    {
        $this->reset('result', 'problem');
    }

    public function check(): void
    {
        $this->look();
    }

    public function import(): void
    {
        if (! $import = $this->look()) {
            return;
        }
        Backup::make('manual');
        $import->run();
        $this->done = __('Done: :added people added, :updated changed, :marriages marriages added.', ['added' => $import->added, 'updated' => $import->updated, 'marriages' => $import->marriages]);
        $this->reset('file', 'result', 'update');
    }

    private function look(): ?FamilyImport
    {
        $this->reset('result', 'problem');
        $this->validate(['file' => 'required|file|max:10240|extensions:csv,txt']);
        $import = new FamilyImport($this->file->getRealPath(), $this->update);

        try {
            $ok = $import->check();
        } catch (InvalidArgumentException $e) {
            $this->problem = $e->getMessage();

            return null;
        }
        $this->result = ['ok' => $ok, 'added' => $import->added, 'errors' => array_slice($import->errors, 0, 50), 'differences' => array_slice($import->differences, 0, 50)];

        return $ok ? $import : null;
    }

    public function render()
    {
        return view('livewire.admin.list')->title(__('Import a family list'));
    }
}
