<?php

namespace App\Livewire\Concerns;

/** Asking the family for something is a part of the market that can be switched off by itself. */
trait InWants
{
    public function bootInWants(): void
    {
        abort_unless(config('family.market') && config('family.wants'), 404);
    }
}
