<section class="card">
    @if ($errors->updatePassword->any()) <p class="error" role="alert">{{ $errors->updatePassword->first() }}</p> @endif
    <form method="post" action="{{ route('user-password.update') }}" class="max-w-md space-y-5">
        @csrf @method('put')
        <x-input name="current_password" type="password" :label="__('Password now')" autocomplete="current-password" required />
        <x-input name="password" type="password" :label="__('New password')" autocomplete="new-password" required />
        <x-input name="password_confirmation" type="password" :label="__('Repeat the new password')" autocomplete="new-password" required />
        <button class="button">{{ __('Save the new password') }}</button>
    </form>
</section>
