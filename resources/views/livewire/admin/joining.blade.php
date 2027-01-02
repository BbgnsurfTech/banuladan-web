<x-admin :title="__('Joining and privacy')" :$done>
    <form wire:submit="save" class="panel max-w-2xl space-y-5">
        <x-tick :label="__('People may ask to join')" :help="__('When this is off, only someone with an invitation can open an account.')" wire:model="joining" />
        <x-tick :label="__('People who ask to join choose their own name')" :help="__('Once their email is confirmed, they look for themselves in the family tree. They see only names, but of the whole family, before anyone has confirmed who they are. A custodian still decides. When this is off, a custodian looks for the name.')" wire:model="choosing" />
        <x-select name="two_step" :label="__('Who must use two-step sign-in?')" :options="['none' => __('Nobody must, everybody may'), 'admins' => __('Administrators'), 'deciders' => __('Custodians, elders and administrators')]" wire:model="two_step" />
        <fieldset class="space-y-4 border-t border-line pt-5">
            <legend class="font-display text-xl font-bold">{{ __('Your privacy') }}</legend>
            <p class="text-soft">{{ __('Everybody can open this page, also without an account.') }} <a class="link" href="{{ route('privacy') }}">{{ __('Look at the page') }}</a></p>
            <x-input name="privacy_days" type="number" min="1" max="90" :label="__('Days within which a question about privacy is answered')" wire:model="privacy_days" />
            <x-input name="privacy_contact" :label="__('Whom people can also speak to: a name, and a phone number or email. Everybody can read it.')" wire:model="privacy_contact" maxlength="200" dir="auto" />
        </fieldset>
        <button class="button">{{ __('Save') }}</button>
    </form>
</x-admin>
