<?php

namespace App\Livewire\Concerns;

/** The directory of skills and workplaces can be switched off on the settings page. */
trait InDirectory
{
    public function bootInDirectory(): void
    {
        abort_unless(config('family.directory'), 404);
    }
}
