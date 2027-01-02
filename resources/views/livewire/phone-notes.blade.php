<section class="card scroll-mt-24" id="phone-notes" x-data="phoneNotes(@js(App\Support\Push::key()), @js($here), @js(['on' => __('This phone gets notifications now.'), 'failed' => __('Notifications could not be switched on. Try again in a moment.')]))" @phone-notes-on="$wire.$refresh()">
    <h2>{{ __('Notifications on this phone') }}</h2>
    <p class="mt-2">{{ __('They tell you that something is new, also when the site is closed. They never say a name, because others may see your phone.') }}</p>
    <p class="note mt-3" x-show="install" x-cloak>{{ __('On an iPhone, first put the site on your Home Screen and open it from there.') }} <a class="link" href="{{ route('how-to') }}#iphone">{{ __('Put the site on an iPhone') }}</a></p>
    <p class="note mt-3" x-show="! can && ! install" x-cloak>{{ __('This browser cannot show notifications.') }}</p>
    <p class="note mt-3" x-show="can && ! on && refused" x-cloak>{{ __('Your phone does not let this site show notifications. Allow it in the settings of your phone or browser, then open this page again.') }}</p>
    <p class="mt-3" x-show="can && ! on && ! refused" x-cloak><button type="button" class="button-plain disabled:opacity-60" :disabled="busy" @click="start()">{{ __('Switch on notifications') }}</button></p>
    <div class="mt-3" x-show="on" x-cloak>
        <p class="font-semibold">{{ __('They are on.') }}</p>
        <div class="mt-2 flex flex-wrap items-center gap-x-5 gap-y-1">
            <button type="button" class="button-plain" wire:click="test">{{ __('Send me one as a test') }}</button>
            <button type="button" class="link min-h-11 cursor-pointer" @click="stop('stop')">{{ __('Switch off on this phone') }}</button>
        </div>
        @error('test') <p class="error" role="alert">{{ $message }}</p> @enderror
    </div>
    @if ($here || $others)
        <fieldset class="mt-4 border-t border-line pt-3"><legend class="sr-only">{{ __('What they are about') }}</legend>
            <p class="font-semibold" aria-hidden="true">{{ __('What they are about') }}</p>
            @if ($quiet = App\Support\Push::quietHours()) <p class="text-soft">{{ __('At night (:hours) nothing comes. It waits until the morning.', ['hours' => $quiet]) }}</p> @endif
            @foreach ($choices as $kind) <x-tick :label="$kind->label()" :help="$kind->help()" wire:model.live="kinds.{{ $kind->value }}" /> @endforeach
        </fieldset>
    @endif
    @if ($others)
        <p class="mt-3 text-soft">{{ __('Other phones or computers of yours that get them: :count', ['count' => $others]) }}</p>
        <button type="button" class="link min-h-11 cursor-pointer" @click="stop('stopAll')">{{ __('Switch off on all of them') }}</button>
    @endif
</section>
