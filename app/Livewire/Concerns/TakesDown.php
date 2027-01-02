<?php

namespace App\Livewire\Concerns;

use App\Enums\Note;
use App\Notifications\FamilyMail;
use Illuminate\Database\Eloquent\Model;

/** Those who look after the writer's house can take something out of the market and put it back, with <x-take-down>. */
trait TakesDown
{
    public string $reason = '';

    /** @return array{Model, string} what is shown, and its address */
    abstract protected function shown(): array;

    public function takeDown(): void
    {
        [$item, $url] = $this->shown();
        abort_unless($item->caredForBy(auth()->user()), 403);
        $this->reason = trim($this->reason);
        $this->validate(['reason' => 'required|string|max:250'], ['reason.required' => __('Write a short reason. The one who shared it reads it.')]);
        $item->update(['stopped_at' => now(), 'stopped_because' => $this->reason]);
        $this->reset('reason');
        $this->say(__('It is taken down. The one who shared it can read your reason.'));
        FamilyMail::deliver($item->user, fn () => [
            'subject' => __('What you shared was taken down'),
            'lines' => [__('Members no longer see :title. The reason:', ['title' => $item->title])],
            'quote' => $item->stopped_because,
            'button' => __('Open it'),
            'url' => $url,
        ], [Note::Mine, fn () => __('What you shared was taken down')]);
    }

    public function putBack(): void
    {
        [$item] = $this->shown();
        abort_unless($item->caredForBy(auth()->user()), 403);
        $item->update(['stopped_at' => null, 'stopped_because' => null]);
        $this->say(__('Members see it again.'));
    }
}
