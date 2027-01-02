{{-- The top of the site on a phone. It stands inside the header of the site, and only one of the two shows. --}}
@props(['title', 'waiting', 'face' => null])
@php($user = auth()->user())
@php($member = (bool) $user?->isMember())
@php($root = $member ? collect(App\Support\Pages::tabs())->keys()->contains(fn ($tab) => request()->routeIs($tab)) : ! request()->routeIs('privacy', 'credits', 'join', 'password.*', 'two-step'))
<div class="hidden h-14 items-center gap-1 px-2 app:flex" x-data="appBar">
    {{-- The logo only hides, so that it is not drawn again when the bar stays for the next page. --}}
    <img src="{{ asset('brand/logo-small.webp') }}" alt="" width="48" height="48" @class(['ms-2 me-1 size-10', 'hidden' => ! $root || request()->routeIs('login', 'two-factor.login')])>
    <span class="contents">@if (! $root) <a href="{{ App\Support\Pages::up() }}" class="grid size-12 flex-none place-items-center rounded-full active:bg-white/15" aria-label="{{ __('Back') }}" @click="back($event)"><x-icon name="back" class="rtl:-scale-x-100" /></a> @endif</span>
    <div class="relative grid min-w-0 flex-1 items-center *:col-start-1 *:row-start-1 *:truncate *:transition *:duration-200">
        <span @class(['font-display text-xl font-bold [word-spacing:.14em]', 'px-3' => request()->routeIs('login', 'two-factor.login')]) lang="en" dir="ltr" :class="past && 'opacity-0 -translate-y-2'" @if (app()->getLocale() === 'ha-Arab') style="text-align: right" @endif>{{ config('family.name') }}</span>
        <span class="text-lg font-semibold opacity-0" aria-hidden="true" :class="past ? 'opacity-100!' : 'translate-y-2'">{{ $title }}</span>
    </div>
    @if ($member)
        @if ($user->decides())
            <a href="{{ route('requests') }}" class="relative grid size-12 flex-none place-items-center rounded-full active:bg-white/15" @if (request()->routeIs('requests')) aria-current="page" @endif><span class="sr-only">{{ __('Requests') }}</span><x-icon name="requests" /><x-count :count="$waiting" class="absolute end-0.5 top-0.5" /></a>
        @endif
        <a href="{{ route('me') }}" class="grid size-12 flex-none place-items-center rounded-full active:bg-white/15"><span class="sr-only">{{ __('My page') }}</span><x-face :name="$user->shownName()" :picture="$face" class="size-9! border-2 border-white/80 text-sm" /></a>
    @elseif ($user)
        <form method="post" action="{{ route('logout') }}">@csrf <button class="min-h-11 cursor-pointer rounded-full px-4 font-semibold active:bg-white/15">{{ __('Sign out') }}</button></form>
    @elseif (! request()->routeIs('login'))
        <a href="{{ route('login') }}" class="flex min-h-11 items-center rounded-full px-4 font-semibold active:bg-white/15">{{ __('Sign in') }}</a>
    @endif
</div>
