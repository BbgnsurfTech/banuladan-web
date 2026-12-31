<?php

namespace App\Livewire\Admin;

use App\Models\User;
use App\Support\Removal;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/** The people who were taken out of the record, with a button to put each one back. */
class Removed extends Component
{
    use ForAdmins;

    public string $problem = '';

    public string $password = '';

    public function putBack(int $id): void
    {
        try {
            $this->done = __(':name is in the record again.', ['name' => Removal::putBack($id)->displayName()]);
        } catch (ValidationException $e) {
            $this->problem = $e->getMessage();
        }
    }

    /** Cannot be undone, so it asks for the password. */
    public function erase(int $id): void
    {
        $this->validate(['password' => 'required|current_password']);
        $this->reset('password');
        Removal::erase($id);
        $this->done = __('The name is erased for good.');
    }

    public function render()
    {
        $removed = Removal::removed();

        return view('livewire.admin.removed', ['removed' => $removed, 'who' => User::whereKey($removed->pluck('user_id')->filter()->unique()->all())->pluck('name', 'id')])->title(__('Removed people'));
    }
}
