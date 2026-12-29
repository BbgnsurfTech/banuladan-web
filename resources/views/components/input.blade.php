@props(['name', 'label', 'type' => 'text', 'value' => ''])
<div>
    <label for="{{ $name }}" class="mb-1 block">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}"
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror {{ $attributes->merge(['dir' => 'ltr'])->class('field') }}>
    @error($name)
        <p id="{{ $name }}-error" class="mt-1 text-alert">{{ $message }}</p>
    @enderror
</div>
