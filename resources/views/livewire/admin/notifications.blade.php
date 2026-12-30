<x-admin :title="__('Notifications')" :intro="__('Which emails go out, and to whom.')" :$done>
    <form wire:submit="save" class="panel max-w-2xl">
        <h2>{{ __('To those who look after the record') }}</h2>
        <x-tick :label="__('Someone asks to join')" wire:model.live="events.join" />
        @if ($events['join'])
            <fieldset class="ms-8 mb-2 border-s-2 border-clay ps-4"><legend class="text-soft">{{ __('Send it to') }}</legend>
                @foreach (['custodian' => __('Custodians'), 'elder' => __('Elders'), 'admin' => __('Administrators')] as $role => $text) <x-tick :label="$text" wire:model="roles" :value="$role" /> @endforeach
                @error('roles') <p class="error" role="alert">{{ $message }}</p> @enderror
            </fieldset>
        @endif
        <x-tick :label="__('A member suggests a correction')" :help="__('Goes to the custodians of that house, or to the administrators when it has none.')" wire:model="events.suggestion" />
        <h2 class="mt-6">{{ __('To members') }}</h2>
        <x-tick :label="__('Their correction was decided')" wire:model="events.decision" />
        <x-tick :label="__('Questions and answers in the family market')" wire:model="events.market" />
        <p class="text-soft">{{ __('Invitations, lost passwords and the answer to a request to join are always sent.') }}</p>
        <h2 class="mt-6">{{ __('To administrators') }}</h2>
        <x-tick :label="__('The automatic backup failed')" wire:model="events.backup_failed" />
        <x-tick :label="__('A new version of the site is ready')" wire:model="events.update" />
        <button class="button mt-5">{{ __('Save') }}</button>
    </form>
</x-admin>
