<?php

namespace App\Livewire\Concerns;

/** The market can be switched off on the settings page. Then none of its pages answer. */
trait InMarket
{
    public function bootInMarket(): void
    {
        abort_unless(config('family.market'), 404);
    }
}
