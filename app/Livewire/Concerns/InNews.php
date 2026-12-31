<?php

namespace App\Livewire\Concerns;

/** Family life can be switched off on the settings page. Then none of its pages answer. */
trait InNews
{
    public function bootInNews(): void
    {
        abort_unless(config('family.news'), 404);
    }
}
