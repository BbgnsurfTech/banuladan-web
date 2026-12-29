<div class="mx-auto max-w-md px-4 py-12">
    @if (! $invitation)
        <h1>{{ __('This link no longer works') }}</h1>
        <p class="mt-4">{{ __('It was used already, or it is older than 14 days. Ask the custodian for a new one.') }}</p>
    @else
        <h1>{{ __('Your invitation') }}</h1>
        <p class="note mt-4">{{ __('This invitation is for :name. If that is not you, please do not continue.', ['name' => app()->getLocale() === 'ha-Arab' ? App\Models\NameSpelling::ajami($invitation->person->name) : $invitation->person->name]) }}</p>
        <form wire:submit="accept" class="mt-6 space-y-5">
            <x-input name="email" type="email" :label="__('Email')" wire:model="email" autocomplete="username" required />
            <x-input name="password" type="password" :label="__('Choose a password')" wire:model="password" autocomplete="new-password" required />
            <x-input name="password_confirmation" type="password" :label="__('Repeat the password')" wire:model="password_confirmation" autocomplete="new-password" required />
            <x-adult />
            <button class="button">{{ __('Open my account') }}</button>
        </form>
    @endif
</div>
