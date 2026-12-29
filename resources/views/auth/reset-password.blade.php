<x-sign-in-box :title="__('Reset password')">
    <form method="post" action="{{ route('password.update') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-input name="email" type="email" :label="__('Email')" :value="old('email', $request->email)" autocomplete="username" required />
        <x-input name="password" type="password" :label="__('New password')" autocomplete="new-password" required />
        <x-input name="password_confirmation" type="password" :label="__('Repeat the new password')" autocomplete="new-password" required />
        <button class="button">{{ __('Save the new password') }}</button>
    </form>
</x-sign-in-box>
