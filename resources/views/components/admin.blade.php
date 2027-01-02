@props(['title', 'intro' => null, 'done' => '', 'problem' => ''])
@php($groups = App\Support\AdminPages::groups())
@php($pages = array_merge(['admin.overview' => __('Administration'), 'admin.analytics' => __('Analytics')], ...array_column(array_values($groups), 1)))
{{-- A request from a part of the page has another address, so the title says it then. --}}
@php($now = array_search($title, $pages, true))
<div class="mx-auto grid max-w-page items-start gap-x-12 gap-y-8 px-4 py-8 md:py-12 lg:grid-cols-[17rem_minmax(0,1fr)]">
    <nav aria-label="{{ __('Administration') }}" class="admin-menu" x-data="{ all: false, group: @js((string) collect($groups)->search(fn ($group) => isset($group[1][$now]))) }" x-on:livewire:navigate.document="all = false">
        <button type="button" class="flex min-h-11 w-full cursor-pointer items-center justify-between rounded-lg border-[1.5px] border-line px-4 font-semibold lg:hidden" @click="all = ! all" :aria-expanded="all" aria-expanded="false" aria-controls="admin-pages">{{ __('Administration pages') }}
            <svg viewBox="0 0 24 24" class="size-5 transition-transform" :class="all && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></button>
        <ul id="admin-pages" class="mt-2 hidden rounded-xl border-[1.5px] border-line bg-page p-2 max-lg:data-[open=true]:block lg:mt-0 lg:block" :data-open="all">
            @foreach (['admin.overview' => ['start', __('Overview')], 'admin.analytics' => ['analytics', __('Analytics')]] as $page => [$icon, $text])
                <li><a href="{{ route($page) }}" class="menu-row" @if ($now === $page) aria-current="page" @endif><x-icon :name="$icon" />{{ $text }}</a></li>
            @endforeach
            {{-- Only the group of this page is open, so the whole menu fits on the screen. --}}
            @foreach ($groups as $name => [$icon, $inside])
                @php($open = isset($inside[$now]))
                <li @class(['mt-1 border-t border-line pt-1' => $loop->first])>
                    <button type="button" class="menu-row {{ $open ? 'font-semibold' : '' }}" @click="group = group === @js($name) ? '' : @js($name)" :aria-expanded="group === @js($name)" aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="admin-group-{{ $loop->index }}"><x-icon :name="$icon" /><span class="min-w-0 flex-1">{{ $name }}</span>
                        <svg viewBox="0 0 24 24" class="size-4! text-soft! transition-transform {{ $open ? 'rotate-180' : '' }}" :class="{ 'rotate-180': group === @js($name) }" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></button>
                    <ul id="admin-group-{{ $loop->index }}" class="ms-5.5 mb-1 border-s-2 border-line ps-2" x-show="group === @js($name)" @if (! $open) style="display: none" @endif>
                        @foreach ($inside as $page => $text)
                            <li><a href="{{ route($page) }}" class="menu-row" @if ($now === $page) aria-current="page" @endif>{{ $text }}</a></li>
                        @endforeach
                    </ul>
                </li>
            @endforeach
            <li class="mt-1 border-t border-line pt-1"><a href="{{ route('how-to') }}" class="menu-row"><x-icon name="how-to" />{{ __('How to') }}</a></li>
        </ul>
    </nav>
    <div class="min-w-0">
        <h1>{{ $title }}</h1>
        @if ($intro) <p class="mt-3 max-w-2xl text-lg text-soft">{{ $intro }}</p> @endif
        @php($topic = ['admin.overview' => 'start', 'admin.access' => 'custodian', 'admin.books' => 'paid-books', 'admin.sales' => 'book-sales', 'admin.history' => 'history', 'admin.credits' => 'credits', 'admin.email' => 'email', 'admin.list' => 'list', 'admin.questions' => 'questions', 'admin.men-and-women' => 'sexes', 'admin.removed' => 'remove', 'admin.backups' => 'backup', 'admin.updates' => 'update'][$now ?: 'admin.overview'] ?? null)
        @if ($topic) <p class="mt-1"><a class="link inline-flex min-h-11 items-center" href="{{ route('how-to') }}#{{ $topic }}">{{ __('Read how to do this') }}</a></p> @endif
        <div>@if ($done) <p class="note mt-5 font-semibold">{{ $done }}</p> @endif</div>
        <div>@if ($problem) <p class="mt-5 rounded-lg border-2 border-hot p-4 wrap-anywhere">{{ $problem }}</p> @endif</div>
        <div class="mt-8">{{ $slot }}</div>
    </div>
</div>
