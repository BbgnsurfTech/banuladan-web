<?php

namespace App\Livewire\Admin;

use App\Models\Recording;
use App\Support\Backup;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Number;
use Livewire\Component;
use RuntimeException;
use Throwable;

class Backups extends Component
{
    use ForAdmins;

    public string $every = 'week';

    public int $keep = 8;

    /** The backup to put back, once the administrator has typed their password. */
    public ?string $chosen = null;

    /** Whether the backup made by hand also holds the voice recordings. */
    public bool $voices = false;

    public string $password = '';

    public string $problem = '';

    public function mount(): void
    {
        $this->fill(['every' => config('family.backups.every'), 'keep' => (int) config('family.backups.keep')]);
        // A download with a wrong password comes back here.
        $this->problem = (string) view()->shared('errors')?->first('password');
    }

    public function save(): void
    {
        $this->validate(['every' => 'required|in:never,day,week', 'keep' => 'required|integer|min:2|max:60']);
        $this->keep(['family.backups.every' => $this->every, 'family.backups.keep' => $this->keep]);
    }

    public function make(): void
    {
        $this->problem = '';

        try {
            Backup::make('manual', $this->voices);
            $this->done = __('The backup is ready. Download it and keep it somewhere safe.');
        } catch (Throwable $e) {
            report($e);
            $this->problem = $e->getMessage();
        }
    }

    public function choose(?string $name): void
    {
        $this->chosen = $name;
        $this->reset('password', 'problem');
        $this->resetValidation();
    }

    public function restore()
    {
        $path = Backup::path((string) $this->chosen);
        $this->validate(['password' => 'required|current_password']);

        try {
            Backup::restore($path);
        } catch (Throwable $e) {
            $this->problem = $e instanceof RuntimeException ? $e->getMessage() : __('The backup could not be put back. Nothing was changed.');
            report($e);

            return null;
        }
        Auth::guard('web')->logoutCurrentDevice();
        session()->invalidate();
        session()->flash('status', __('The record is back as it was in the backup. Please sign in again.'));

        return $this->redirectRoute('login');
    }

    public function remove(string $name): void
    {
        File::delete(Backup::path($name));
        $this->choose(null);
        $this->done = __('Deleted.');
    }

    public function render()
    {
        return view('livewire.admin.backups', [
            'backups' => Backup::all(),
            'recordings' => ($size = (int) Recording::sum('size')) ? Number::fileSize($size, 1) : null,
            'cron' => Cache::get('upkeep.cron'),
            'reasons' => ['manual' => __('Made by hand'), 'auto' => __('Automatic'), 'update' => __('Before an update'), 'restore' => __('Before an older backup was put back')],
        ])->title(__('Backups'));
    }
}
