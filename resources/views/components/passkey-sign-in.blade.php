{{-- Only shown in a browser that can use passkeys. --}}
<div class="space-y-3 border-t border-line pt-5" x-cloak x-show="able" x-data="passkey(@js(['broken' => __('That did not work. Check your internet and try again.'), 'stopped' => __('No passkey was used. If you have none yet, sign in with your password and add one on My page.'), 'unknown' => __('This passkey does not open an account here. Sign in with your password.'), 'late' => __('That took too long. Load the page again and start over.')]))">
    <button type="button" class="button-plain" x-on:click="enter" x-bind:disabled="busy">{{ __('Sign in with a passkey') }}</button>
    <p class="text-soft">{{ __('With your fingerprint, your face or the code of your phone, if you added this on My page.') }}</p>
    <p class="error" role="alert" x-show="wrong" x-text="wrong"></p>
</div>
