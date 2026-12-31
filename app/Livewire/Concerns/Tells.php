<?php

namespace App\Livewire\Concerns;

use Illuminate\Validation\ValidationException;

/**
 * Tells people whether what they pressed worked. The message opens in the middle of the page, in <x-teller>.
 * A page can call say(), or fill its property "done" or "problem", which hold for one answer of the server.
 */
trait Tells
{
    public function bootTells(): void
    {
        foreach (['done', 'problem'] as $property) {
            if (property_exists($this, $property)) {
                $this->$property = '';
            }
        }
    }

    /** Not on "dehydrate": Livewire has already collected the events by then. */
    public function renderingTells(): void
    {
        foreach (['done' => true, 'problem' => false] as $property => $good) {
            if (property_exists($this, $property) && $this->$property !== '') {
                $this->say($this->$property, $good);
            }
        }
    }

    /** A form that was not right. One problem is named, several are marked in the form. */
    public function exceptionTells($e): void
    {
        if ($e instanceof ValidationException) {
            $problems = array_unique($e->validator->errors()->all());
            $this->say(count($problems) === 1 ? reset($problems) : __('Some parts still need your attention. They are marked in red.'), false);
        }
    }

    protected function say(string $text, bool $good = true): void
    {
        $this->dispatch('told', text: $text, good: $good);
    }

    /** For the page that opens next. */
    protected function sayNext(string $text): void
    {
        session()->flash('told', $text);
    }
}
