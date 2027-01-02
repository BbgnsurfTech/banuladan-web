@php($title = ['refused' => __('We could not confirm you yet'), 'waiting' => __('Waiting for a custodian')][$claim?->status] ?? __('Your access is switched off'))
<div class="flex flex-1 flex-col"><x-gate compact :$title>
    @if ($claim?->status === 'refused')
        <p class="note"><bdi>{{ $claim->answer }}</bdi></p>
        <form wire:submit="again" class="mt-6 space-y-5">
            <x-input name="full_name" :label="__('Your full name')" wire:model="full_name" dir="auto" required />
            <x-input name="parents" :label="__('Your father\'s and mother\'s names')" wire:model="parents" dir="auto" required />
            <x-input name="grandparents" :label="__('Your grandparents\' names, if you know them')" wire:model="grandparents" dir="auto" />
            <x-textarea name="note" :label="__('Anything else that helps us know you')" wire:model="note" />
            <button class="button">{{ __('Send again') }}</button>
        </form>
    @elseif ($claim?->status === 'waiting')
        @if (config('family.choosing') && auth()->user()->hasVerifiedEmail())
            <livewire:choose-name />
        @else
            <p class="text-lg">{{ __('Thank you. A custodian will look for you in the record. We will email you when they have decided.') }}</p>
        @endif
    @else
        <p class="text-lg">{{ __('Please ask an administrator of the family.') }}</p>
    @endif
    @if ($claim && ! auth()->user()->hasVerifiedEmail())
        <div class="note mt-6 space-y-3">
            <p>{{ __('First confirm your email. Press the link we sent to :email.', ['email' => auth()->user()->email]) }} @if (config('family.choosing') && $claim->status === 'waiting') {{ __('After that you can look for your name in the family tree.') }} @endif</p>
            <button class="button-plain" wire:click="confirmEmail">{{ __('Send the email again') }}</button>
            @if ($sent) <p role="status">{{ __('Sent. Please look in your spam folder too.') }}</p> @endif
            @error('email') <p class="error">{{ $message }}</p> @enderror
        </div>
    @endif
</x-gate></div>
