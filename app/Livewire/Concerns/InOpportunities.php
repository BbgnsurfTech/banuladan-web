<?php

namespace App\Livewire\Concerns;

/** Opportunities and guidance can be switched off on the settings page. Then none of their pages answer. */
trait InOpportunities
{
    public function bootInOpportunities(): void
    {
        abort_unless(config('family.opportunities'), 404);
    }
}
