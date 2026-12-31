<?php

namespace App\Livewire\Concerns;

/** The support fund is off until the elders agree. Until then its page does not answer. */
trait InFund
{
    public function bootInFund(): void
    {
        abort_unless(config('family.fund'), 404);
    }
}
