<form wire:submit="joinName" class="max-w-md space-y-3">
    @if ($user->waits())
        <dl class="facts">
            <dt>{{ __('What they wrote') }}</dt><dd><bdi>{{ $user->claim->full_name }}</bdi></dd>
            <dt>{{ __('Father and mother') }}</dt><dd><bdi>{{ $user->claim->parents }}</bdi></dd>
            @if ($user->claim->grandparents) <dt>{{ __('Grandparents') }}</dt><dd><bdi>{{ $user->claim->grandparents }}</bdi></dd> @endif
        </dl>
    @endif
    <livewire:person-picker wire:model="name" :label="__('Who is this in the family record?')" :key="'name-'.$user->id" />
    @error('name') <p class="error" role="alert">{{ $message }}</p> @enderror
    <div class="flex flex-wrap items-center gap-4">
        <button class="button">{{ $user->waits() ? __('Join to this name and let them in') : __('Join to this name') }}</button>
        <button type="button" class="link min-h-11 cursor-pointer" wire:click="startJoining(null)">{{ __('Cancel') }}</button>
        @if ($user->person) <button type="button" class="link min-h-11 cursor-pointer" wire:click="removeName({{ $user->id }})" wire:confirm="{{ __('Take this name off the account?') }}">{{ __('Take the name off') }}</button> @endif
    </div>
</form>
