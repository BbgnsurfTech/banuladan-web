<x-admin :title="__('Notifications')" :intro="__('Which emails and phone notifications go out, and to whom.')" :$done>
    <form wire:submit="save" class="panel max-w-2xl">
        <h2>{{ __('On the phone') }}</h2>
        <x-tick :label="__('Notifications on the phones of members')" :help="__('Each member switches them on for their own phone and chooses what they are about. They come beside the emails below, and for new announcements in Family life. They never say a name.')" wire:model.live="push" />
        @if ($push)
            @php($hours = array_map(fn ($hour) => sprintf('%02d:00', $hour), range(0, 23)))
            <div class="ms-8 mb-3 border-s-2 border-clay ps-4">
                <div class="grid grid-cols-2 items-end gap-4">
                    <x-select name="quiet_from" :label="__('Nothing comes from')" :options="$hours" wire:model="quiet_from" />
                    <x-select name="quiet_to" :label="__('until')" :options="$hours" wire:model="quiet_to" />
                </div>
                <p class="mt-2 text-soft">{{ __('What happens at night comes in the morning. Choose the same hour twice if it may come at any time.') }}</p>
            </div>
        @endif
        <p class="text-soft">{{ __('Members who get them: :count', ['count' => $readers]) }}</p>
        @if ($trouble) <p class="note mt-3">{{ __('On :day a notification could not be sent (:what). If this stays, ask the company that hosts the site whether it may connect to fcm.googleapis.com and web.push.apple.com.', ['day' => $trouble['at']->timezone(config('family.timezone'))->format('d/m/Y H:i'), 'what' => $trouble['what']]) }}</p> @endif
        <h2 class="mt-6">{{ __('By email') }}</h2>
        <p class="text-soft">{{ __('What you switch off here does not come to the phone either.') }}</p>
        <h3 class="mt-4 text-lg font-semibold">{{ __('To those who look after the record') }}</h3>
        <x-tick :label="__('Someone asks to join')" wire:model.live="events.join" />
        @if ($events['join'])
            <fieldset class="ms-8 mb-2 border-s-2 border-clay ps-4"><legend class="text-soft">{{ __('Send it to') }}</legend>
                @foreach (['custodian' => __('Custodians'), 'elder' => __('Elders'), 'admin' => __('Administrators')] as $role => $text) <x-tick :label="$text" wire:model="roles" :value="$role" /> @endforeach
                @error('roles') <p class="error" role="alert">{{ $message }}</p> @enderror
            </fieldset>
        @endif
        <x-tick :label="__('A member suggests a correction')" :help="__('Goes to the custodians of that house, or to the administrators when it has none.')" wire:model="events.suggestion" />
        <h3 class="mt-6 text-lg font-semibold">{{ __('To members') }}</h3>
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
        <h3 class="mt-6 text-lg font-semibold">{{ __('To administrators') }}</h3>
        <x-tick :label="__('The automatic backup failed')" wire:model="events.backup_failed" />
        <x-tick :label="__('A new version of the site is ready')" wire:model="events.update" />
        <button class="button mt-5">{{ __('Save') }}</button>
    </form>
</x-admin>
