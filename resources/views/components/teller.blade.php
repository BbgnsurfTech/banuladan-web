{{-- Shows that the site is working, and then whether it worked. The rest is in "teller" in resources/js/app.js. --}}
@php($next = session('told') ?? (session('status') === 'password-updated' ? __('Your password was changed.') : null))
<div x-data="teller(@js([
        'next' => $next,
        'trouble' => session('trouble'),
        'debug' => (bool) config('app.debug'),
        'offline' => __('There is no answer from the site. Check your internet connection, then look whether it was saved before you try again.'),
        'broken' => __('Something went wrong on the site. Look whether it was saved before you try again. If it happens again, tell an administrator.'),
        'errors' => [
            403 => __('You may not do this, or it was changed in the meantime. Load the page again.'),
            404 => __('This is no longer here. Someone else may have dealt with it. Load the page again.'),
            419 => __('This page was open for too long, so nothing was saved. Load it again.'),
            429 => __('That was too often in a short time. Wait a minute and try again.'),
            503 => __('The site is being updated. Try again in a few minutes.'),
        ],
    ]))" @told.window="tell($event.detail.text, $event.detail.good)" @pageshow.window="$event.persisted && reset()" @keydown.escape.window="good && reset()">
    <div class="teller-bar" x-show="quick && ! busy" x-cloak aria-hidden="true"></div>
    <div class="fixed inset-0 z-50 cursor-wait" :class="{ 'bg-black/30': slow, 'pointer-events-none': going }" x-show="busy" x-cloak>
        <div class="teller-card" x-show="slow" role="status">
            <span class="teller-ring"><img src="{{ asset('brand/logo-small.webp') }}" alt="" width="80" height="80" class="size-20"></span>
            <p class="font-semibold" x-text="long ? @js(__('Still working. Please keep this page open.')) : @js(__('Working on it'))"></p>
        </div>
    </div>
    <div class="pointer-events-none fixed inset-0 z-50" role="status">
        <template x-if="good">
            <button type="button" class="teller-card pointer-events-auto cursor-pointer" @click="reset()">
                <svg viewBox="0 0 52 52" class="teller-mark text-link" aria-hidden="true"><circle cx="26" cy="26" r="24"/><path d="M15 27l8 8 15-17"/></svg>
                <span class="teller-done">{{ __('Done') }}</span>
                <span class="wrap-anywhere" x-text="text"></span>
            </button>
        </template>
    </div>
    <dialog x-ref="bad" class="teller-card m-0 backdrop:bg-black/40" aria-labelledby="teller-title" aria-describedby="teller-text" @close="after()">
        <svg viewBox="0 0 52 52" class="teller-mark text-alert" aria-hidden="true"><circle cx="26" cy="26" r="24"/><path d="M26 14v16M26 37v.5"/></svg>
        <h2 id="teller-title">{{ __('That did not work') }}</h2>
        <p id="teller-text" class="wrap-anywhere" x-text="text"></p>
        <div class="flex flex-wrap justify-center gap-3">
            <button type="button" class="button" x-show="reload" @click="location.reload()">{{ __('Load the page again') }}</button>
            <button type="button" :class="reload ? 'button-plain' : 'button'" @click="$refs.bad.close()">{{ __('Close') }}</button>
        </div>
    </dialog>
</div>
