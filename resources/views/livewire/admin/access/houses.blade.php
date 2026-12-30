<p class="font-semibold">{{ __('Looks after the house of') }}</p>
<ul class="mt-1">
    @foreach ($user->custodianOf as $house)
        <li class="flex items-center gap-3" wire:key="house-{{ $house->id }}">{{ $house->head->displayName() }} <button class="link min-h-11 cursor-pointer" wire:click="removeHouse({{ $house->id }})" aria-label="{{ __('Remove :name', ['name' => $house->head->displayName()]) }}">{{ __('Remove') }}</button></li>
    @endforeach
</ul>
<div class="mt-3 max-w-md space-y-3">
    <livewire:person-picker wire:model="head.{{ $user->id }}" :label="__('Add a house: who is its head?')" :key="'head-'.$user->id.'-'.$user->custodianOf->count()" />
    <button class="button-plain" wire:click="addHouse({{ $user->id }})">{{ __('Add this house') }}</button>
</div>
