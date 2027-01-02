{{-- The three languages side by side, for the installed app. --}}
<div {{ $attributes->class('grid grid-cols-3 gap-1 rounded-2xl bg-tint p-1') }} role="group" aria-label="{{ __('Language') }}">
    @foreach (config('family.locales') as $code => $locale)
        <form method="post" action="{{ route('language', $code) }}">
            @csrf
            <button lang="{{ $code }}" dir="{{ $locale['dir'] }}" aria-pressed="{{ app()->getLocale() === $code ? 'true' : 'false' }}"
                class="min-h-11 w-full cursor-pointer rounded-xl px-2 leading-none aria-pressed:bg-teal aria-pressed:font-semibold aria-pressed:text-white {{ $code === 'ha-Arab' ? 'text-xl' : 'text-base' }}">{{ $locale['label'] }}</button>
        </form>
    @endforeach
</div>
