<x-admin :title="__('Email')" :intro="__('Invitations, lost passwords and notices are sent from this mailbox.')" :$done :$problem>
    @unless ($sends) <p class="note mb-6">{{ __('The site cannot send email yet, so invitations and lost passwords do not arrive.') }}</p> @endunless
    <div class="grid items-start gap-8 xl:grid-cols-[minmax(0,1fr)_20rem]">
        <form wire:submit="save" class="panel grid gap-5 sm:grid-cols-2">
            <x-input name="address" type="email" :label="__('The site sends from this address')" wire:model="address" required />
            <x-input name="sender" :label="__('Name of the sender')" wire:model="sender" required />
            <x-input name="host" :label="__('Outgoing mail server')" wire:model.blur="host" dir="ltr" placeholder="mail.example.com" required />
            <x-select name="port" :label="__('Port')" :options="[465 => '465 (SSL)', 587 => '587 (STARTTLS)']" wire:model="port" />
            <x-input name="username" :label="__('User name of the mailbox')" wire:model.blur="username" dir="ltr" autocomplete="off" required />
            <x-input name="password" type="password" :label="$known ? __('Password (leave empty to keep the one saved)') : __('Password of the mailbox')" wire:model="password" autocomplete="new-password" />
            <div class="flex flex-wrap gap-3 sm:col-span-2">
                <button class="button">{{ __('Save') }}</button>
                @if ($sends) <button type="button" class="button-plain" wire:click="test" wire:loading.attr="disabled">{{ __('Send me a test') }}</button> @endif
                @if ($chosen) <button type="button" class="button-plain" wire:click="forget" wire:confirm="{{ __('Remove this mailbox from the site?') }}">{{ __('Remove') }}</button> @endif
            </div>
        </form>
        <section class="card">
            <h2>{{ __('Where to find this') }}</h2>
            <ol class="mt-3 list-decimal space-y-2 ps-5">
                <li>{{ __('In cPanel, open Email Accounts and create a mailbox for the site.') }}</li>
                <li>{{ __('Press Connect Devices beside it.') }}</li>
                <li>{{ __('Copy the outgoing server, the port and the user name from there.') }}</li>
            </ol>
            <p class="mt-3 text-soft">{{ __('The password is stored encrypted and is never shown again.') }}</p>
        </section>
    </div>
</x-admin>
