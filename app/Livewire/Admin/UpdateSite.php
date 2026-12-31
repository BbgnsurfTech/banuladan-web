<?php

namespace App\Livewire\Admin;

use App\Support\Backup;
use App\Support\Updates;
use Livewire\Component;
use Throwable;

/** The page runs the steps one after the other, so that no single request takes too long for shared hosting. */
class UpdateSite extends Component
{
    use ForAdmins;

    public string $problem = '';

    /** @var string[] */
    public array $obstacles = [];

    public function mount(): void
    {
        $this->problem = (string) session('problem');
    }

    public function check(): void
    {
        $this->try(function () {
            Updates::check();
            $new = Updates::available();
            $this->done = $new ? __('Version :version is ready to install.', ['version' => $new['version']]) : __('This site has the newest version.');
        });
    }

    /** Step 1. Nothing is touched when something is in the way. */
    public function prepare(): bool
    {
        return $this->try(function () {
            $this->obstacles = Updates::obstacles(request()->getSchemeAndHttpHost());

            if ($this->obstacles) {
                $this->say(__('The update cannot start:').' '.implode(' ', $this->obstacles), false);
            }

            return ! $this->obstacles;
        });
    }

    /** Step 2. */
    public function backup(): bool
    {
        return $this->try(fn () => (bool) Backup::make('update'));
    }

    /** Step 3. The page then sends the form that installs it. */
    public function fetch(): bool
    {
        return $this->try(fn () => (bool) Updates::fetch());
    }

    private function try(callable $step): bool
    {
        $this->problem = '';
        $this->obstacles = [];

        try {
            return $step() ?? true;
        } catch (Throwable $e) {
            report($e);
            $this->problem = mb_substr($e->getMessage(), 0, 400);

            return false;
        }
    }

    public function render()
    {
        return view('livewire.admin.updates', [
            'installed' => Updates::installed(),
            'known' => Updates::known(),
            'new' => Updates::available(),
            'last' => Updates::last(),
        ])->title(__('Updates'));
    }
}
