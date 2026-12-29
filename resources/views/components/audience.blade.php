@props(['part', 'label'])
<div>
    <label for="visible-{{ $part }}" class="mb-1 block text-soft">{{ __('Who sees it') }} <span class="sr-only">{{ $label }}</span></label>
    <select id="visible-{{ $part }}" class="field" wire:model="visible.{{ $part }}">
        @foreach (App\Enums\Audience::cases() as $audience) <option value="{{ $audience->value }}">{{ $audience->label() }}</option> @endforeach
    </select>
</div>
