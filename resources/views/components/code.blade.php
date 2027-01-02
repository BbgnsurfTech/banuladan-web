{{-- The six numbers of the second step. It is one field, so pasting, filling in by the phone and reading aloud work as usual.
     Alpine draws the six boxes over it (sixNumbers in resources/js/app.js). Without JavaScript it is a plain field. --}}
@props(['name' => 'code', 'id' => null, 'label', 'problem' => null])
@php($id ??= $name)
<div x-data="sixNumbers" x-init="look">
    <label for="{{ $id }}" class="mb-1 block font-semibold">{{ $label }}</label>
    <div class="six" dir="ltr" x-on:input.capture="tidy" x-on:paste="paste">
        <input id="{{ $id }}" name="{{ $name }}" class="field" inputmode="numeric" autocomplete="one-time-code" maxlength="9" required x-ref="field"
            x-on:focus="again" x-on:blur="look" x-on:click="press" x-on:selectionchange.document="look" x-on:submit.window="again"
            @error($name) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror {{ $attributes }}>
        <div class="six-boxes" aria-hidden="true" wire:ignore x-cloak>
            @for ($i = 0; $i < 6; $i++)<i x-text="value[{{ $i }}] ?? ''" x-bind:data-here="here({{ $i }})"></i>@endfor
        </div>
    </div>
    @error($name) <p id="{{ $id }}-error" class="error" role="alert">{{ $problem ?? $message }}</p> @enderror
</div>
