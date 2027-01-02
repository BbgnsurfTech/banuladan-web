@props(['name', 'label', 'current' => null, 'help' => null, 'longest' => 1200])
{{-- Makes the photo smaller before it is sent, because phone cameras make large files. It is kept when the form around it is saved. --}}
<div x-data="photo(@js($name), {{ $longest }})">
    <p class="mb-1 font-semibold" id="{{ $name }}-label">{{ $label }}</p>
    @if ($current) <img x-show="! preview" src="{{ $current }}" alt="" class="mb-3 aspect-4/3 w-full max-w-64 rounded-lg border-[1.5px] border-line object-cover"> @endif
    <div wire:ignore>
        <img x-show="preview" x-cloak :src="preview" alt="" class="mb-3 aspect-4/3 w-full max-w-64 rounded-lg border-[1.5px] border-clay object-cover">
        <input id="{{ $name }}" type="file" accept="image/jpeg,image/png,image/webp" class="peer sr-only" aria-describedby="{{ $name }}-label" @change="open($event)">
        <label for="{{ $name }}" class="button-plain peer-focus-visible:outline-3 peer-focus-visible:outline-clay">{{ $current ? __('Choose another photo') : __('Choose a photo') }}</label>
        <span role="status" class="ms-3 text-soft" x-text="busy ? @js(__('Working on it')) : ''"></span><bdi dir="ltr" class="text-soft" x-show="busy && part" x-cloak x-text="' ' + part + '%'"></bdi>
        <p class="error" role="alert" x-show="wrong" x-cloak>{{ __('This picture could not be used. Try another one.') }}</p>
    </div>
    @if ($help) <p class="mt-2 text-soft">{{ $help }}</p> @endif
    @error($name) <p class="error" role="alert">{{ $message }}</p> @enderror
    {{ $slot }}
</div>
