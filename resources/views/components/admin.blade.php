@props(['title', 'intro' => null, 'done' => '', 'problem' => ''])
@php($pages = [
    'admin.overview' => __('Overview'), 'admin.analytics' => __('Analytics'), 'admin.access' => __('Access and custodians'), 'admin.site' => __('Site settings'), 'admin.front-page' => __('Front page'),
    'admin.books' => __('Paid family books'), 'admin.history' => __('History in the book'), 'admin.credits' => __('Credits'),
    'admin.email' => __('Email'), 'admin.notifications' => __('Notifications'), 'admin.ai' => __('AI help'), 'admin.list' => __('Import a family list'), 'admin.questions' => __('Questions about the record'), 'admin.men-and-women' => __('Men and women'), 'admin.removed' => __('Removed people'), 'admin.backups' => __('Backups'), 'admin.updates' => __('Updates'), 'how-to' => __('How to'),
])
<div class="mx-auto grid max-w-page items-start gap-x-12 gap-y-8 px-4 py-8 md:py-12 lg:grid-cols-[15rem_minmax(0,1fr)]">
    <nav aria-label="{{ __('Administration') }}" class="lg:sticky lg:top-24" x-data="{ all: false }" x-on:livewire:navigate.document="all = false">
        <button type="button" class="flex min-h-11 w-full cursor-pointer items-center justify-between rounded-lg border-[1.5px] border-line px-4 font-semibold lg:hidden" @click="all = ! all" :aria-expanded="all">{{ __('Administration pages') }}
            <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></button>
        <ul class="mt-2 hidden rounded-xl border-t-[6px] border-clay bg-tint p-2 max-lg:data-[open=true]:block lg:mt-0 lg:block" :data-open="all">
            @foreach ($pages as $page => $text)
                <li><a href="{{ route($page) }}" @if (request()->routeIs($page) || $title === $text) aria-current="page" @endif class="flex min-h-11 items-center rounded-lg px-3 hover:bg-page aria-[current=page]:bg-teal aria-[current=page]:font-semibold aria-[current=page]:text-white">{{ $text }}</a></li>
            @endforeach
        </ul>
    </nav>
    <div class="min-w-0">
        <h1>{{ $title }}</h1>
        @if ($intro) <p class="mt-3 max-w-2xl text-lg text-soft">{{ $intro }}</p> @endif
        @php($topic = ['admin.overview' => 'start', 'admin.access' => 'custodian', 'admin.books' => 'paid-books', 'admin.history' => 'history', 'admin.credits' => 'credits', 'admin.email' => 'email', 'admin.list' => 'list', 'admin.questions' => 'questions', 'admin.men-and-women' => 'sexes', 'admin.removed' => 'remove', 'admin.backups' => 'backup', 'admin.updates' => 'update'][array_search($title, $pages, true) ?: 'admin.overview'] ?? null)
        @if ($topic) <p class="mt-1"><a class="link inline-flex min-h-11 items-center" href="{{ route('how-to') }}#{{ $topic }}">{{ __('Read how to do this') }}</a></p> @endif
        <div>@if ($done) <p class="note mt-5 font-semibold">{{ $done }}</p> @endif</div>
        <div>@if ($problem) <p class="mt-5 rounded-lg border-2 border-hot p-4 wrap-anywhere">{{ $problem }}</p> @endif</div>
        <div class="mt-8">{{ $slot }}</div>
    </div>
</div>
