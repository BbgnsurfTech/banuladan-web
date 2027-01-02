{{-- Offers to put the site on the phone. The rest is in "installer" in resources/js/app.js. It stays away once the site is installed, or after "Not now". --}}
<section data-stays="install" x-data="installer" x-show="open" x-cloak @install-help.window="ask()" class="border-b border-line bg-tint nav:hidden" aria-labelledby="install-title">
    <div class="mx-auto max-w-page px-4 py-3">
        <div class="flex items-center gap-3">
            <img src="{{ asset('brand/app-192.png') }}" alt="" width="192" height="192" class="size-12 flex-none">
            <div class="min-w-0"><p id="install-title" class="font-semibold">{{ __('Put :family on your phone', ['family' => config('family.name')]) }}</p>
                <p class="text-sm text-soft">{{ __('It opens like an app, with its own picture on your screen.') }}</p></div>
        </div>
        <div x-show="steps" x-cloak class="mt-3" role="status">
            <ol x-show="apple" class="list-decimal space-y-1 ps-6">
                <li>{{ __('Open this page in Safari.') }}</li>
                <li>{{ __('Press the share button, the square with an arrow that points up. On a newer iPhone, press the three dots first.') }}</li>
                <li>{{ __('Choose "Add to Home Screen", then press "Add".') }}</li>
            </ol>
            <ol x-show="! apple" class="list-decimal space-y-1 ps-6">
                <li>{{ __('Open this page in Chrome.') }}</li>
                <li>{{ __('Press the three dots at the top.') }}</li>
                <li>{{ __('Choose "Add to Home screen" or "Install app", then press "Install".') }}</li>
            </ol>
        </div>
        <div class="mt-2 flex flex-wrap items-center gap-x-5">
            <button type="button" class="button min-h-11" x-show="! steps" @click="install()">{{ __('Install the app') }}</button>
            <button type="button" class="link min-h-11 cursor-pointer" @click="later()"><span x-text="steps ? @js(__('Close')) : @js(__('Not now'))"></span></button>
        </div>
    </div>
</section>
