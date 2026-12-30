@props(['name', 'label', 'type' => 'text', 'value' => '', 'narrow' => false, 'id' => null])
@php($id ??= $name)
<div @class(['sm:col-span-1!' => $narrow])>
    <label for="{{ $id }}" class="mb-1 block font-semibold">{{ $label }}</label>
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}"
        @error($name) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror {{ $attributes->merge(['dir' => 'ltr'])->class('field') }}>
    @error($name)
        <p id="{{ $id }}-error" class="mt-1 text-alert">{{ $message }}</p>
    @enderror
</div>
