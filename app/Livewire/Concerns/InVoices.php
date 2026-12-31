<?php

namespace App\Livewire\Concerns;

/** The voice recordings can be switched off on the settings page. Then none of their pages answer. */
trait InVoices
{
    public function bootInVoices(): void
    {
        abort_unless(config('family.voices'), 404);
    }
}
