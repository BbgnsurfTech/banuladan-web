@props(['name', 'label', 'options'])
<div>
    <label for="{{ $name }}" class="mb-1 block font-semibold">{{ $label }}</label>
    <select id="{{ $name }}" {{ $attributes->merge(['class' => 'field']) }}>@foreach ($options as $value => $text) <option value="{{ $value }}">{{ $text }}</option> @endforeach</select>
    @error($name) <p class="error" role="alert">{{ $message }}</p> @enderror
</div>
