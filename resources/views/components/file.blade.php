@props(['label', 'name' => 'file'])
{{-- A file that is sent as soon as it is chosen. The form around it needs x-data="upload('file')" and a button <x-send>. --}}
<div>
    <label for="{{ $name }}" class="mb-1 block font-semibold">{{ $label }}</label>
    <input id="{{ $name }}" type="file" wire:model="{{ $name }}" {{ $attributes->class('field') }}>
    <div wire:ignore>
        <div x-show="sending" x-cloak class="mt-3 space-y-2">
            <div class="flex items-center justify-between gap-3">
                <p class="font-semibold"><span role="status" x-text="sending ? @js(__('Sending the file')) : ''"></span> <bdi dir="ltr" x-text="part + '%'"></bdi></p>
                <button type="button" class="link min-h-11 cursor-pointer" x-show="part > 0 && part < 100" x-on:click="stop">{{ __('Cancel') }}</button>
            </div>
            <div class="h-2 overflow-hidden rounded-full bg-tint" role="progressbar" aria-label="{{ __('Sending the file') }}" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="part"><div class="h-full bg-teal transition-[width] motion-reduce:transition-none" :style="`width:${part}%`"></div></div>
            <p class="text-soft" role="status" x-text="waiting ? @js(__('It goes on by itself as soon as the file is here.')) : ''"></p>
        </div>
        <p class="mt-2 text-soft" role="status" x-text="here && ! sending && $wire.{{ $name }} ? @js(__('The file is here.')) : ''"></p>
        <p class="error" role="alert" x-show="lost" x-cloak>{{ __('The file did not arrive. Choose it again.') }}</p>
    </div>
    @error($name) <p class="error" role="alert">{{ $message }}</p> @enderror
</div>
