<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <p><a class="inline-flex min-h-11 items-center underline underline-offset-4" href="{{ route('me') }}">{{ __('My page') }}</a></p>
        <h1 class="mt-2">{{ __('Two-step sign-in') }}</h1>
        <p class="mt-3 max-w-2xl text-lg">{{ __('After your password, the site asks for a code from your phone. So nobody can use your account with the password alone.') }}</p>
    </div>
</section>
<x-relief />
<div class="mx-auto max-w-page px-4 py-10">
<div class="max-w-2xl space-y-8">
    @if ($needed) <p class="note font-semibold">{{ __('You help to look after the family record, so your account needs this. Switch it on to go on.') }}</p> @endif

    @if ($codes)
        <section class="panel scroll-mt-24 space-y-4" wire:key="codes-{{ $codes[0] }}" x-init="$nextTick(() => $el.scrollIntoView())" x-data="keeper(@js(implode("\n", $codes)))">
            <h2>{{ __('Keep your recovery codes') }}</h2>
            <p>{{ __('If you lose your phone, one of these codes lets you in. Each works once. Write them on paper or keep them in a safe place that is not on this phone. They are not shown again.') }}</p>
            <ul class="grid gap-x-6 gap-y-2 rounded-lg bg-tint p-4 font-mono text-lg sm:grid-cols-2" dir="ltr">
                @foreach ($codes as $one) <li>{{ $one }}</li> @endforeach
            </ul>
            <div class="flex flex-wrap items-center gap-3">
                <button type="button" class="button" x-on:click="copy">{{ __('Copy the codes') }}</button>
                <a class="button-plain" download="{{ Str::slug(config('family.name')) }}-codes.txt" href="data:text/plain;charset=utf-8,{{ rawurlencode(config('family.name')."\n".auth()->user()->email."\n\n".implode("\n", $codes)."\n") }}">{{ __('Save them as a file') }}</a>
                <span role="status" class="empty:hidden" x-text="copied ? @js(__('Copied.')) : ''"></span>
            </div>
        </section>
    @endif

    @if ($on)
        <section class="panel space-y-5">
            <h2>{{ __('It is on') }}</h2>
            <p>{{ __('Since :date. Recovery codes left: :count.', ['date' => auth()->user()->two_factor_confirmed_at->timezone(config('family.timezone'))->format('d/m/Y'), 'count' => $left]) }}</p>
            <p class="text-soft">{{ __('For a new phone, switch it off here and then on again with the new one.') }}</p>
            <form wire:submit="newCodes" class="space-y-4">
                <div class="max-w-sm"><x-input name="password" type="password" :label="__('Password, to be sure it is you')" wire:model="password" autocomplete="current-password" required /></div>
                <div class="flex flex-wrap items-center gap-3">
                    <button class="button">{{ __('Make new recovery codes') }}</button>
                    @unless ($demanded) <button type="button" class="button-plain" wire:click="stop">{{ __('Switch it off') }}</button> @endunless
                </div>
                @if ($demanded) <button type="button" class="link min-h-11 cursor-pointer" wire:click="stop">{{ __('Switch it off to use another phone') }}</button> @endif
            </form>
        </section>
    @elseif ($key)
        <section class="panel space-y-6">
            <h2>{{ __('Connect your phone') }}</h2>
            <ol class="list-decimal space-y-6 ps-6">
                <li class="space-y-2"><p>{{ __('You need an app that makes the codes. On an iPhone, the Passwords app can do it. On Android, install Google Authenticator from the Play Store.') }}</p></li>
                <li class="space-y-3"><p>{{ __('Are you on that phone now? Then press this button. The app opens and keeps the key.') }}</p>
                    <a class="button-plain" href="{{ $address }}">{{ __('Open in the app') }}</a>
                    <p>{{ __('Are you on a computer? Then scan this picture with the app.') }}</p>
                    @if ($picture) <img src="{{ $picture }}" alt="{{ __('Picture with the key for the app') }}" width="240" height="240" class="rounded-lg bg-white"> @endif
                    <p>{{ __('Neither works? Type this key into the app:') }} <bdi dir="ltr" class="block font-mono text-lg font-semibold wrap-anywhere select-all">{{ trim(chunk_split($key, 4, ' ')) }}</bdi></p></li>
                <li><form wire:submit="confirm" class="space-y-4">
                    <div class="max-w-xs"><x-input name="code" :label="__('The code with six numbers that the app shows')" wire:model="code" inputmode="numeric" autocomplete="one-time-code" maxlength="9" required /></div>
                    <button class="button">{{ __('Switch it on') }}</button>
                </form></li>
            </ol>
        </section>
    @else
        <section class="panel space-y-5">
            <h2>{{ __('Switch it on') }}</h2>
            <p>{{ __('It takes about three minutes. Have your phone with you. Other phones and computers that are signed in to your account are signed out.') }}</p>
            <form wire:submit="start" class="space-y-4">
                <div class="max-w-sm"><x-input name="password" type="password" :label="__('Password, to be sure it is you')" wire:model="password" autocomplete="current-password" required /></div>
                <button class="button">{{ __('Go on') }}</button>
            </form>
        </section>
    @endif
</div>
</div>
</div>
