<?php

namespace App\Livewire\Concerns;

use App\Support\Phone;
use Closure;

/** Forms with <x-phone>: a country and a number, which are kept together as one number with the country code. */
trait AsksPhone
{
    /** @var array<string, ?string> the chosen country for each number in the form */
    public array $country = [];

    /** Fills in the country, and gives the number as it is dialled there. */
    protected function openPhone(string $key, ?string $saved): string
    {
        [$this->country[$key], $number] = Phone::split($saved);

        return $number;
    }

    protected function isPhone(string $key): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($key) {
            if (! is_string($value) || ! Phone::read($value, $this->countryOf($key))) {
                $fail(Phone::wrong($this->countryOf($key)));
            }
        };
    }

    protected function fullPhone(string $key, ?string $number): ?string
    {
        $phone = blank($number) ? null : Phone::read($number, $this->countryOf($key));

        return $phone ? Phone::full($phone) : null;
    }

    private function countryOf(string $key): string
    {
        $region = $this->country[$key] ?? null;

        return is_string($region) && isset(Phone::codes()[$region]) ? $region : Phone::home();
    }
}
