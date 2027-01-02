<x-admin :title="__('Name and language')" :$done>
    <form wire:submit="save" class="panel max-w-2xl space-y-5">
        <x-input name="name" :label="__('Name of the family, as the site shows it')" wire:model="name" required />
        <x-select name="locale" :label="__('First language for visitors')" :options="array_map(fn ($l) => $l['label'], config('family.locales'))" wire:model="locale" />
        <x-select name="timezone" :label="__('Time zone')" :options="array_combine($zones, $zones)" wire:model="timezone" />
        <x-input name="calling_code" :label="__('Country code for phone numbers')" wire:model="calling_code" inputmode="numeric" required />
        <button class="button">{{ __('Save') }}</button>
    </form>
</x-admin>
