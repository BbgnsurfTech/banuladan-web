{{-- The bar at the bottom of a phone or tablet, in the installed app and in a browser. It goes where the menu at the top stands open in a row. Pressing the page where the reader already is goes to its top, then fetches it again. --}}
@props(['fresh'])
<nav data-stays="tabs" class="app-tabs flex nav:hidden print:hidden" aria-label="{{ __('Main pages') }}">
    @foreach (App\Support\Pages::tabs() as $page => [$text, $here])
        <a href="{{ route($page) }}" @if ($here) aria-current="page" @endif @if (request()->routeIs($page)) x-data @click="if (scrollY > 40) { $event.preventDefault(); scrollTo({ top: 0, behavior: 'smooth' }) }" @endif>
            <span class="pill"><x-icon :name="$page" />@if ($page === 'news') <x-fresh :count="$fresh" class="absolute -top-1 end-1.5 border-page!" /> @endif</span>
            <span class="words">{{ $text }}</span>
        </a>
    @endforeach
</nav>
