@props(['name', 'label', 'type' => 'text', 'value' => '', 'narrow' => false, 'id' => null])
@php($id ??= $name)
@php($wrong = $errors->has($name) ? ['aria-invalid' => 'true', 'aria-describedby' => $id.'-error'] : [])
<div @class(['sm:col-span-1!' => $narrow])>
    <label for="{{ $id }}" class="mb-1 block font-semibold">{{ $label }}</label>
    @if ($type === 'password')
        <x-password :id="$id" name="{{ $name }}" {{ $attributes->merge($wrong) }} />
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}" {{ $attributes->merge(['dir' => 'ltr', ...$wrong])->class('field') }}>
    @endif
    @error($name)
        <p id="{{ $id }}-error" class="mt-1 text-alert">{{ $message }}</p>
    @enderror
</div>
