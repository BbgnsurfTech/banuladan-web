<?php

namespace App\Livewire\Concerns;

/** Buying together is a part of the market that can be switched off by itself. */
trait InJointBuys
{
    public function bootInJointBuys(): void
    {
        abort_unless(config('family.market') && config('family.joint_buys'), 404);
    }
}
