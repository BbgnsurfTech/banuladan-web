<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

trait SlowsDown
{
    /** Stops one address from sending the same form again and again. */
    protected function slowDown(string $what, int $perHour, string $field): void
    {
        $key = $what.'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, $perHour)) {
            throw ValidationException::withMessages([$field => __('Too many tries. Please wait an hour.')]);
        }
        RateLimiter::hit($key, 3600);
    }
}
