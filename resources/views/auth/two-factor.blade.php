<x-sign-in-box :title="__('Your second step')">
    <div class="space-y-5" x-data="{ lost: @js($errors->has('recovery_code')) }">
        <form method="post" action="{{ route('two-factor.login.store') }}" class="space-y-5" x-show="! lost">
            @csrf
            <p>{{ __('Open the app on your phone that makes the codes, and type the code for :family.', ['family' => config('family.name')]) }}</p>
            <div><label for="code" class="mb-1 block font-semibold">{{ __('Code with six numbers') }}</label>
                <input id="code" name="code" class="field" dir="ltr" inputmode="numeric" autocomplete="one-time-code" maxlength="9" required autofocus x-on:change="$el.value = $el.value.replace(/\D/g, '')">
                @error('code') <p class="error" role="alert">{{ __('This code is not right. Wait for the next one, and check that the clock of your phone is right.') }}</p> @enderror</div>
            <button class="button">{{ __('Sign in') }}</button>
        </form>
        <form method="post" action="{{ route('two-factor.login.store') }}" class="space-y-5" x-show="lost" x-cloak>
            @csrf
            <p>{{ __('Type one of the recovery codes that you kept. Each works once.') }}</p>
            <div><label for="recovery_code" class="mb-1 block font-semibold">{{ __('Recovery code') }}</label>
                <input id="recovery_code" name="recovery_code" class="field" dir="ltr" autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="40" required x-on:change="$el.value = $el.value.toLowerCase().replace(/\s/g, '')">
                @error('recovery_code') <p class="error" role="alert">{{ __('This recovery code is not right, or it was used already.') }}</p> @enderror</div>
            <button class="button">{{ __('Sign in') }}</button>
            <p class="text-soft">{{ __('No codes either? Ask another administrator of the family to switch off your second step. Then your password is enough again.') }}</p>
        </form>
        <p><button type="button" class="link min-h-11 cursor-pointer" x-on:click="lost = ! lost" x-text="lost ? @js(__('I have my phone')) : @js(__('I do not have my phone'))"></button></p>
        <p><a class="link inline-flex min-h-11 items-center" href="{{ route('login') }}">{{ __('Start again') }}</a></p>
    </div>
</x-sign-in-box>
