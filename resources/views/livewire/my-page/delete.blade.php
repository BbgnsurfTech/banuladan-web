<section class="card">
    <p>{{ __('This removes your login and everything you wrote about yourself. It cannot be undone. Your name stays in the family record unless a custodian hides it.') }}</p>
    <form wire:submit="deleteAccount" class="mt-4 max-w-md space-y-4">
        <x-input name="delete_password" type="password" :label="__('Password, to be sure it is you')" wire:model="delete_password" autocomplete="current-password" required />
        <button class="button-plain text-alert">{{ __('Delete my account') }}</button>
    </form>
</section>
