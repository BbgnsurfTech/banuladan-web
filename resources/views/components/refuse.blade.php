@props(['key', 'action', 'label'])
<form wire:submit="{{ $action }}" class="flex flex-wrap items-end gap-3">
    <div class="min-w-56 flex-1">
        <label for="answer-{{ $key }}" class="mb-1 block text-soft">{{ __('Reason, if the answer is no. They will read it.') }}</label>
        <input id="answer-{{ $key }}" class="field" dir="auto" maxlength="250" wire:model="answer.{{ $key }}">
    </div>
    <button class="button-plain">{{ $label }}</button>
</form>
