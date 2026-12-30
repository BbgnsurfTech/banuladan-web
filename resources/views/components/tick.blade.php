@props(['label', 'help' => null])
<label class="flex cursor-pointer items-start gap-3 py-2">
    <input type="checkbox" {{ $attributes->merge(['class' => 'mt-1 size-5 flex-none accent-teal']) }}>
    <span><span class="font-semibold">{{ $label }}</span>@if ($help)<span class="block text-soft">{{ $help }}</span>@endif</span>
</label>
