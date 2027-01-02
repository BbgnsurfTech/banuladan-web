<form wire:submit="saveEmployment" class="panel space-y-5" id="employment">
    <p class="text-soft">{{ __('The family asks so that relatives can help each other. The custodians of your house, the elders and the administrators see your answer. Change it when something changes.') }}</p>
    <div class="grid gap-5 sm:grid-cols-2">
        <x-employment :label="__('My answer')" :note="false" wire:model="employment" />
        <x-select name="employment_for" :label="__('Who else may see it')" :options="['me' => __('Nobody else'), 'close' => __('Close family'), 'members' => __('All members')]" wire:model="employment_for" />
    </div>
    <button class="button">{{ __('Save') }}</button>
</form>
