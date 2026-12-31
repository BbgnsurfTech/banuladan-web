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
        <x-tick :label="__('Requests for guidance and their answers')" wire:model="events.guidance" />
        <x-tick :label="__('Weekly email with what is new')" :help="__('New names, family life and new adverts, once a week. Each member gets only what they may read, and can switch it off on My page or in the email itself.')" wire:model.live="weekly" />
        @if ($weekly)
            <div class="ms-8 mb-3 space-y-4 border-s-2 border-clay ps-4">
                <x-select name="weekly_day" :label="__('Day it goes out, from 8 in the morning')" :options="[__('Sunday'), __('Monday'), __('Tuesday'), __('Wednesday'), __('Thursday'), __('Friday'), __('Saturday')]" wire:model="weekly_day" />
                <x-input name="weekly_hourly" type="number" min="4" max="1000" :label="__('At most this many in one hour')" wire:model="weekly_hourly" />
                <p class="text-soft">{{ __('A shared server refuses emails above its limit. So a large family gets them spread over the day.') }}</p>
                <button type="button" class="button-plain" wire:click="tryWeekly" wire:loading.attr="disabled">{{ __('Send it to me now, as a test') }}</button>
            </div>
        @endif
        <p class="text-soft">{{ __('Invitations, lost passwords and the answer to a request to join are always sent.') }}</p>
        <h2 class="mt-6">{{ __('To administrators') }}</h2>
        <x-tick :label="__('The automatic backup failed')" wire:model="events.backup_failed" />
        <x-tick :label="__('A new version of the site is ready')" wire:model="events.update" />
        <button class="button mt-5">{{ __('Save') }}</button>
    </form>
</x-admin>
