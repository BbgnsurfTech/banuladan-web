<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <p><a class="inline-flex min-h-11 items-center underline underline-offset-4" href="{{ route('me') }}">{{ __('My page') }}</a></p>
        <h1 class="mt-2">{{ __('Passkeys') }}</h1>
        <p class="mt-3 max-w-2xl text-lg">{{ __('With a passkey you sign in the way you unlock your phone: with your fingerprint, your face or its code. There is nothing to type and nothing to remember.') }}</p>
    </div>
</section>
<x-relief />
<div class="mx-auto max-w-page px-4 py-10">
<div class="max-w-2xl space-y-8">
    @if ($passkeys->isNotEmpty())
        <section class="panel">
            <h2>{{ __('Your passkeys') }}</h2>
            <ul class="mt-4 space-y-3">
                @foreach ($passkeys as $one)
                    <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 rounded-lg bg-tint p-4" wire:key="passkey-{{ $one->id }}">
                        <div class="min-w-0">
                            <p class="font-semibold wrap-anywhere"><bdi>{{ $one->name }}</bdi></p>
                            <p class="text-soft">@if ($one->authenticator) <bdi>{{ $one->authenticator }}</bdi>. @endif {{ __('Added on :date.', ['date' => $one->created_at->timezone(config('family.timezone'))->format('d/m/Y')]) }}
                                {{ $one->last_used_at ? __('Last used on :date.', ['date' => $one->last_used_at->timezone(config('family.timezone'))->format('d/m/Y')]) : __('Not used yet.') }}</p>
                        </div>
                        <button type="button" class="button-plain" wire:click="remove({{ $one->id }})" wire:confirm="{{ __('Remove the passkey “:name”? It then no longer opens your account.', ['name' => $one->name]) }}" aria-label="{{ __('Remove :name', ['name' => $one->name]) }}">{{ __('Remove') }}</button>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="panel space-y-5" x-data="passkey(@js(['broken' => __('That did not work. Check your internet and try again.'), 'stopped' => __('Nothing was added. Try again when you are ready.'), 'known' => __('This phone or computer already has a passkey for your account.'), 'late' => __('That took too long. Load the page again and start over.')]))">
        <h2>{{ __('Add a passkey') }}</h2>
        <p>{{ __('Do this on the phone or computer that you want to sign in with. Use only one that is yours, because whoever can unlock it can open your account.') }}</p>
        <p class="note" x-show="! able" x-cloak>{{ __('This browser cannot use passkeys. Try the newest Chrome or Safari, on a phone that has a screen lock.') }}</p>
        @if ($open)
            <form class="space-y-4" x-show="able" x-cloak x-on:submit.prevent="add" wire:key="add">
                <div class="max-w-sm"><x-input name="passkey-name" :label="__('A name, so that you know it again')" x-model="name" dir="auto" maxlength="60" autocomplete="off" required /></div>
                <p class="error" role="alert" x-show="wrong" x-text="wrong" x-cloak></p>
                <div class="flex flex-wrap items-center gap-3">
                    <button class="button" x-bind:disabled="busy">{{ __('Add this phone or computer') }}</button>
                    <button type="button" class="button-plain" wire:click="stop">{{ __('Cancel') }}</button>
                </div>
            </form>
        @else
            <form wire:submit="start" class="space-y-4" x-show="able" x-cloak wire:key="start">
                <div class="max-w-sm"><x-input name="password" type="password" :label="__('Password, to be sure it is you')" wire:model="password" autocomplete="current-password" required /></div>
                <button class="button">{{ __('Go on') }}</button>
            </form>
        @endif
    </section>

    <section class="panel">
        <h2>{{ __('Good to know') }}</h2>
        <ul class="mt-3 list-disc space-y-2 ps-5">
            <li>{{ __('Your password keeps working. If you lose your phone, sign in with your password and remove its passkey here.') }}</li>
            <li>{{ __('With a passkey the site does not ask for the code of two-step sign-in, because the passkey needs both your phone and you. With your password it still asks.') }}</li>
            <li>{{ __('Your fingerprint and your face stay on your phone. This site never receives them.') }}</li>
            <li>{{ __('A passkey keeps working when you change your password. Remove the ones you do not know.') }}</li>
        </ul>
    </section>
</div>
</div>
</div>
