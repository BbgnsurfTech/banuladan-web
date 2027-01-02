{{-- Offers notifications on the first screen of the app, until the reader chooses or says "Not now". The rest is in resources/js/phone-notes.js. --}}
@if (App\Support\Push::on() && ! App\Models\Device::here(auth()->user()))
    <section class="card" x-data="phoneNotes(@js(App\Support\Push::key()), false, @js(['on' => __('This phone gets notifications now.'), 'failed' => __('Notifications could not be switched on. Try again in a moment.')]))" x-show="offer" x-cloak aria-labelledby="notes-offer">
        <h2 id="notes-offer" class="text-lg!">{{ __('Get a notification when something is new') }}</h2>
        <p class="mt-1 text-soft">{{ __('It never says a name, because others may see your phone. You choose on My page what it is about.') }}</p>
        <div class="mt-3 flex flex-wrap items-center gap-x-5">
            <button type="button" class="button min-h-11 disabled:opacity-60" :disabled="busy" @click="start()">{{ __('Switch on notifications') }}</button>
            <button type="button" class="link min-h-11 cursor-pointer" @click="later()">{{ __('Not now') }}</button>
        </div>
    </section>
@endif
