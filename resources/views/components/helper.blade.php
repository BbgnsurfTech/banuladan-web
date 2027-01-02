{{-- The AI helper on every page: a round button in the corner that opens the chat of the page Ask over the page where the reader is. Answerer::beside() says who sees it.
     The chat itself is only fetched when someone opens the window. The rest is in "helper" in resources/js/app.js. --}}
@php($helper = App\Support\Assistant::name())
<div x-data="helper" class="print:hidden" @helper-answered="open || (news = true)">
    <div class="helper-corner" :class="away && ! hello && 'away'" x-show="! open">
        <div class="helper-hello" x-show="hello" x-cloak x-transition.opacity.duration.300ms>
            <button type="button" class="cursor-pointer py-3 ps-4 text-start" x-on:click="show"><strong class="block">{{ __('I am :helper, the AI helper', ['helper' => $helper]) }}</strong>{{ __('Ask me about the family') }}</button>
            <button type="button" class="grid size-11 flex-none cursor-pointer place-items-center text-soft" x-on:click="hello = false"><x-icon name="close" class="size-4!" /><span class="sr-only">{{ __('Close') }}</span></button>
        </div>
        <button type="button" class="helper-button" x-ref="button" x-on:click="show" aria-haspopup="dialog">
            <x-helper-face class="size-full" />
            <span class="helper-mark" aria-hidden="true">AI</span>
            <i class="helper-news" x-show="news" x-cloak></i>
            <span class="helper-name">{{ __('Ask :helper', ['helper' => $helper]) }}</span>
            <span class="sr-only" role="status" x-text="news ? @js(__('The answer is here')) : ''"></span>
        </button>
    </div>
    <dialog class="helper-panel" x-ref="panel" aria-labelledby="helper-title" x-on:close="$event.target === $el && closed()" x-on:click="$event.target === $el && close()" x-on:keydown.escape="$event.target.closest('dialog') === $el && close()">
        <div class="flex flex-none items-center gap-3 bg-deep py-2.5 ps-4 pe-2 text-white">
            <x-helper-face class="size-11" />
            <div class="min-w-0 flex-1 leading-tight">
                <h2 id="helper-title" class="truncate text-xl! rtl:py-1 rtl:leading-normal!">{{ $helper }}</h2>
                <p class="text-sm text-white/85">{{ __('AI helper') }}</p>
            </div>
            <button type="button" class="grid size-11 flex-none cursor-pointer place-items-center rounded-full hover:bg-white/15" x-on:click="close"><x-icon name="close" /><span class="sr-only">{{ __('Close') }}</span></button>
        </div>
        <livewire:ask panel lazy />
    </dialog>
</div>
