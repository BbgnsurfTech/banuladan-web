{{-- The three languages side by side, for phones. "light" is for a dark background. --}}
@props(['light' => false])
<div {{ $attributes->class('grid grid-cols-3 gap-1 rounded-2xl p-1 '.($light ? 'bg-black/25 text-white' : 'bg-tint')) }} role="group" aria-label="{{ __('Language') }}">
    @foreach (config('family.locales') as $code => $locale)
        <form method="post" action="{{ route('language', $code) }}">
            @csrf
            <button lang="{{ $code }}" dir="{{ $locale['dir'] }}" aria-pressed="{{ app()->getLocale() === $code ? 'true' : 'false' }}"
                class="min-h-11 w-full cursor-pointer rounded-xl px-2 leading-none aria-pressed:font-semibold {{ $light ? 'aria-pressed:bg-white aria-pressed:text-[#084f4f]' : 'aria-pressed:bg-teal aria-pressed:text-white' }} {{ $code === 'ha-Arab' ? 'text-xl' : 'text-base' }}">{{ $locale['label'] }}</button>
        </form>
    @endforeach
</div>
