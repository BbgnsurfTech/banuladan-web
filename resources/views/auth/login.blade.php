<x-sign-in-box :title="__('Sign in')">
    <form method="post" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <x-input name="email" type="email" :label="__('Email')" :value="old('email')" autocomplete="username" required x-init="matchMedia('(min-width: 64rem)').matches && $el.focus()" />
        <x-input name="password" type="password" :label="__('Password')" autocomplete="current-password" required />
        <div class="flex flex-wrap items-center justify-between gap-x-4">
            <label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="remember" class="size-5 accent-teal"> {{ __('Remember me') }}</label>
            <a class="link inline-flex min-h-11 items-center" href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
        </div>
        <button class="button">{{ __('Sign in') }}</button>
    </form>
    <x-passkey-sign-in />
    @if (config('family.joining')) <p class="app:text-center">{{ __('No account yet?') }} <a class="link inline-flex min-h-11 items-center font-semibold" href="{{ route('join') }}">{{ __('Ask to join') }}</a></p> @endif
</x-sign-in-box>
