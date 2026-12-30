{{-- A country and a phone number. The page needs the trait AsksPhone, and "key" names the number in it. --}}
@props(['name', 'key', 'label'])
<div role="group" aria-labelledby="{{ $name }}-label">
    <label id="{{ $name }}-label" for="{{ $name }}" class="mb-1 block font-semibold">{{ $label }}</label>
    <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,11rem),1fr))] gap-2">
        <select id="{{ $name }}-country" class="field" aria-label="{{ __('Country of the number') }}" wire:model="country.{{ $key }}">
            @foreach (App\Support\Phone::countries() as $region => $country) <option value="{{ $region }}">{{ $country }}</option> @endforeach
        </select>
        <input id="{{ $name }}" name="{{ $name }}" type="tel" dir="ltr" maxlength="30" wire:model="{{ $name }}"
            @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror {{ $attributes->class('field') }}>
    </div>
    @error($name) <p id="{{ $name }}-error" class="mt-1 text-alert">{{ $message }}</p> @enderror
</div>
