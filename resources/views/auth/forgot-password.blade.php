<x-sign-in-box :title="__('Reset password')">
    <p>{{ __('Enter your email and we will send you a link to choose a new password.') }}</p>
    <form method="post" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <x-input name="email" type="email" :label="__('Email')" :value="old('email')" autocomplete="username" required x-init="matchMedia('(min-width: 64rem)').matches && $el.focus()" />
        <button class="button">{{ __('Send the link') }}</button>
    </form>
    <p class="app:text-center"><a class="link inline-flex min-h-11 items-center" href="{{ route('login') }}">{{ __('Back to sign in') }}</a></p>
</x-sign-in-box>
