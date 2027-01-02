<x-sign-in-box :title="__('Sign in')">
    <form method="post" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <x-input name="email" type="email" :label="__('Email')" :value="old('email')" autocomplete="username" required autofocus />
        <x-input name="password" type="password" :label="__('Password')" autocomplete="current-password" required />
        <label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="remember" class="size-5"> {{ __('Remember me') }}</label>
        <button class="button">{{ __('Sign in') }}</button>
    </form>
    <x-passkey-sign-in />
    <p><a class="link" href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a></p>
    @if (config('family.joining')) <p>{{ __('No account yet?') }} <a class="link" href="{{ route('join') }}">{{ __('Ask to join') }}</a></p> @endif
</x-sign-in-box>
