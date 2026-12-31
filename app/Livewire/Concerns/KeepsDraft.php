<?php

namespace App\Livewire\Concerns;

use App\Models\Draft;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;

/**
 * Forms that save by themselves what someone types, so that pressing Back or losing the connection costs nothing.
 * The form shows <x-draft> with the names of its properties, and <x-draft-note> above it. A visitor without an account keeps it in their session.
 */
trait KeepsDraft
{
    /** When the draft that was brought back was last saved. Empty for a form that starts empty. */
    #[Locked]
    public string $draftFrom = '';

    /** The name of the form, such as "suggest-12", or null when no form is open. */
    abstract protected function draftForm(): ?string;

    /** What to keep, or null when nothing was written yet. */
    abstract protected function draftData(): ?array;

    abstract protected function useDraft(array $data): void;

    /** Empties the form after a draft is discarded. */
    abstract protected function startOver(): void;

    /** The page asks for this a moment after someone stops typing. */
    #[Renderless]
    public function keepDraft(): void
    {
        $this->storeDraft();
    }

    public function finishLater()
    {
        if (! $this->storeDraft()) {
            $this->say(__('Nothing is written yet.'), false);

            return null;
        }

        return $this->afterDraft();
    }

    /** Where to go when someone wants to finish later. */
    protected function afterDraft()
    {
        $this->say($this->keptWords());

        return null;
    }

    protected function keptWords(): string
    {
        return __('Kept as a draft. You find it on My page.');
    }

    public function discardDraft(): void
    {
        $this->forgetDraft();
        $this->resetValidation();
        $this->startOver();
        $this->say(__('The draft is discarded.'));
    }

    /** A form that was not right stays a draft too. */
    public function exceptionKeepsDraft($e): void
    {
        if ($e instanceof ValidationException) {
            $this->storeDraft();
        }
    }

    protected function openDraft(): void
    {
        $this->draftFrom = '';
        if (! $form = $this->draftForm()) {
            return;
        }
        $draft = auth()->check() ? Draft::where('user_id', auth()->id())->where('form', $form)->first()?->only('data', 'updated_at') : session("drafts.$form");
        if (is_array($draft['data'] ?? null)) {
            $this->useDraft($draft['data']);
            $this->draftFrom = now()->parse($draft['updated_at'])->timezone(config('family.timezone'))->format('d/m/Y H:i');
        }
    }

    /** @return bool whether there is a draft now */
    protected function storeDraft(): bool
    {
        $form = $this->draftForm();
        $data = $form ? $this->draftData() : null;
        if ($data === null || strlen(json_encode($data)) > 60000) {
            $this->forgetDraft();

            return false;
        }
        if (auth()->check()) {
            Draft::updateOrCreate(['user_id' => auth()->id(), 'form' => $form], ['data' => $data])->touch();
        } else {
            session()->put("drafts.$form", ['data' => $data, 'updated_at' => now()->toIso8601String()]);
        }
        $this->dispatch('draft', id: $this->getId(), kept: true);

        return true;
    }

    protected function forgetDraft(): void
    {
        $this->draftFrom = '';
        if ($form = $this->draftForm()) {
            auth()->check() ? Draft::where('user_id', auth()->id())->where('form', $form)->delete() : session()->forget("drafts.$form");
        }
        $this->dispatch('draft', id: $this->getId(), kept: false);
    }
}
