<x-page :title="__('More')">
<div class="mx-auto w-full max-w-2xl space-y-6 px-4 py-6">
    <h1>{{ __('More') }}</h1>
    <a href="{{ route('me') }}" class="card flex items-center gap-4 p-4! active:bg-tint">
        <x-face :name="$person?->displayName() ?? $user->name" :picture="$face" class="size-16! text-2xl" />
        <span class="min-w-0 flex-1"><span class="block text-lg leading-snug font-semibold"><bdi>{{ $person?->displayName() ?? $user->name }}</bdi></span><span class="block text-soft">{{ __('My page') }}</span></span>
        <x-icon name="next" class="size-5! text-soft rtl:-scale-x-100" />
    </a>
    <ul class="rows"><x-app-row :href="route('books')" icon="books">{{ __('My family books') }}</x-app-row></ul>
    @foreach ($groups as $group => $rows)
        @continue(! $rows)
        <section>
            <h2 class="px-1 text-base! text-soft">{{ $group }}</h2>
            <ul class="rows mt-2">
                @foreach ($rows as $page => $text) <x-app-row :href="route($page)" :icon="$page" :count="['requests' => $waiting, 'news' => $fresh][$page] ?? 0">{{ $text }}</x-app-row> @endforeach
            </ul>
        </section>
    @endforeach
    <section>
        <h2 class="px-1 text-base! text-soft">{{ __('Language') }}</h2>
        <x-languages class="mt-2" />
    </section>
    <ul class="rows">
        <li x-data="installer" x-show="phone" x-cloak><button type="button" class="flex min-h-14 w-full cursor-pointer items-center gap-3 px-4 py-2 text-start hover:bg-tint active:bg-tint" @click="$dispatch('install-help')"><span class="grid size-9 flex-none place-items-center rounded-xl bg-tint text-link"><x-icon name="share" class="size-5!" /></span>{{ __('Install the app') }}</button></li>
        @if (App\Models\Credit::linkedFor($user)) <x-app-row :href="route('credits')" icon="credits">{{ __('Credits') }}</x-app-row> @endif
        <x-app-row :href="route('how-to')" icon="how-to">{{ __('How to') }}</x-app-row>
        <x-app-row :href="route('privacy')" icon="privacy">{{ __('Your privacy') }}</x-app-row>
        <x-app-row :href="route('home', ['site' => 1])" icon="site">{{ __('The front page of the site') }}</x-app-row>
    </ul>
    <form method="post" action="{{ route('logout') }}">
        @csrf
        <button class="card flex min-h-14 w-full cursor-pointer items-center justify-center gap-2 py-2! font-semibold text-alert active:bg-tint"><x-icon name="leave" class="size-5! rtl:-scale-x-100" />{{ __('Sign out') }}</button>
    </form>
    <p class="text-center text-sm text-soft">{{ config('family.name') }} {{ App\Support\Updates::installed()['version'] }}</p>
</div>
</x-page>
