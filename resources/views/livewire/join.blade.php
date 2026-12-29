<div class="mx-auto max-w-md px-4 py-12">
    <h1>{{ __('Ask to join') }}</h1>
    <p class="mt-3">{{ __('Tell us who you are. A custodian of the family will look for you in the record and let you in.') }}</p>
    <form wire:submit="send" class="mt-6 space-y-5">
        <x-input name="full_name" :label="__('Your full name')" wire:model="full_name" dir="auto" autocomplete="name" required />
        <x-input name="parents" :label="__('Your father\'s and mother\'s names')" wire:model="parents" dir="auto" required />
        <x-input name="grandparents" :label="__('Your grandparents\' names, if you know them')" wire:model="grandparents" dir="auto" />
        <x-input name="phone" type="tel" :label="__('Phone, so that a custodian can call you')" wire:model="phone" autocomplete="tel" />
        <x-textarea name="note" :label="__('Anything else that helps us know you')" wire:model="note" />
        <x-input name="email" type="email" :label="__('Email')" wire:model="email" autocomplete="username" required />
        <x-input name="password" type="password" :label="__('Password')" wire:model="password" autocomplete="new-password" required />
        <x-input name="password_confirmation" type="password" :label="__('Repeat the password')" wire:model="password_confirmation" autocomplete="new-password" required />
        <x-adult />
        <p class="text-soft">{{ __('Only the custodians, elders and administrators see what you write here.') }}</p>
        <button class="button">{{ __('Send') }}</button>
    </form>
    <p class="mt-5">{{ __('Did a custodian send you a link? Open that link instead.') }}</p>
</div>
