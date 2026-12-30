@props(['name', 'label', 'rows' => 3])
<div>
    <label for="{{ $name }}" class="mb-1 block font-semibold">{{ $label }}</label>
    <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}" dir="auto" @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror {{ $attributes->class('field') }}></textarea>
    @error($name) <p id="{{ $name }}-error" class="error">{{ $message }}</p> @enderror
</div>
