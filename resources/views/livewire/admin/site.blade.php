<x-admin :title="__('Site settings')" :$done>
    <form wire:submit="save" class="panel max-w-2xl space-y-5">
        <x-input name="name" :label="__('Name of the family, as the site shows it')" wire:model="name" required />
        <x-select name="locale" :label="__('First language for visitors')" :options="array_map(fn ($l) => $l['label'], config('family.locales'))" wire:model="locale" />
        <x-select name="timezone" :label="__('Time zone')" :options="array_combine($zones, $zones)" wire:model="timezone" />
        <x-tick :label="__('People may ask to join')" :help="__('When this is off, only someone with an invitation can open an account.')" wire:model="joining" />
        <x-tick :label="__('People who ask to join choose their own name')" :help="__('Once their email is confirmed, they look for themselves in the family tree. They see only names, but of the whole family, before anyone has confirmed who they are. A custodian still decides. When this is off, a custodian looks for the name.')" wire:model="choosing" />
        <x-tick :label="__('Family market')" :help="__('Members can advertise what they sell or do, and only members see it. When this is off, the adverts are kept but nobody sees them.')" wire:model="market" />
        <x-input name="calling_code" :label="__('Country code for phone numbers')" wire:model="calling_code" inputmode="numeric" required />
        <button class="button">{{ __('Save') }}</button>
    </form>
</x-admin>
