<?php

namespace App\Livewire\Admin;

use App\Support\Settings;

/** Checked on every action, beside the check on the address. */
trait ForAdmins
{
    /** Shown once after something was saved. */
    public string $done = '';

    public function bootForAdmins(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $this->done = '';
    }

    protected function keep(array $values): void
    {
        app(Settings::class)->put($values);
        $this->done = __('Saved.');
    }
}
