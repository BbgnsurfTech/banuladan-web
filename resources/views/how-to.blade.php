<x-page :title="__('How to')">
<div x-data="guide" @scroll.window.throttle.100ms="read()" @resize.window.throttle.250ms="read()" class="mx-auto grid max-w-page items-start gap-x-12 gap-y-8 px-4 py-8 md:py-12 lg:grid-cols-[18rem_minmax(0,1fr)]">
    <div class="lg:col-start-2">
        <h1>{{ __('How to') }}</h1>
        <p class="mt-3 max-w-2xl text-lg text-soft">{{ __('Short steps for the work you do on this site.') }} {{ __('In the pictures, a red frame shows what to press or fill in, with the number of the step. The names in them are invented.') }}</p>
    </div>
    {{-- On a phone the menu scrolls away, so this bar says where the reader is. --}}
    <div x-show="passed" x-cloak class="fixed inset-x-0 top-15 app:top-[calc(3.5rem+env(safe-area-inset-top))] z-20 flex min-h-12 items-center gap-3 border-b border-line bg-tint px-4 lg:hidden">
        <span class="size-2.5 flex-none rounded-full bg-clay" aria-hidden="true"></span>
        <span class="min-w-0 flex-1 truncate font-semibold" x-text="title"></span>
        <a href="#guide" class="link flex min-h-11 items-center whitespace-nowrap">{{ __('All topics') }}</a>
    </div>
    <nav id="guide" x-ref="menu" aria-label="{{ __('In this guide') }}" class="rounded-xl border-t-[6px] border-clay bg-tint p-4 lg:sticky lg:top-24 lg:row-span-2 lg:row-start-1 lg:max-h-[calc(100vh-7rem)] lg:overflow-y-auto">
        @foreach ($parts as $part)
            <p @class(['px-2 font-semibold', 'mt-4' => ! $loop->first])>{{ $part['title'] }}</p>
            <ul>
                @foreach ($part['topics'] as $id => $topic)
                    <li><a href="#{{ $id }}" @click="go(@js($id))" :aria-current="now === @js($id) && 'true'" class="block rounded-lg border-s-4 border-transparent px-2 py-2 hover:bg-page aria-[current=true]:border-clay aria-[current=true]:bg-teal aria-[current=true]:font-semibold aria-[current=true]:text-white">{{ $topic['title'] }}</a></li>
                @endforeach
            </ul>
        @endforeach
    </nav>
    <div class="min-w-0 space-y-12 lg:col-start-2">
        @foreach ($parts as $part)
            <section>
                <h2>{{ $part['title'] }}</h2>
                <div class="mt-4 space-y-5">
                    @foreach ($part['topics'] as $id => $topic)
                        <article id="{{ $id }}" class="card scroll-mt-12 lg:scroll-mt-6" :class="now === @js($id) && 'border-clay!'" data-title="{{ $topic['title'] }}">
                            <h3 class="text-xl font-semibold">{{ $topic['title'] }}</h3>
                            <ol class="mt-4 space-y-3">
                                @foreach ($topic['steps'] as $step)
                                    <li class="flex gap-3"><span class="inline-flex size-7 flex-none items-center justify-center rounded-full bg-teal text-sm font-bold text-white" aria-hidden="true">{{ $loop->iteration }}</span><span class="min-w-0 flex-1 pt-0.5 xl:flex xl:items-start xl:justify-between xl:gap-6"><span class="min-w-0">{{ App\Support\HowTo::text($step) }}</span>
                                        @if ($picture = App\Support\HowTo::picture($id, $loop->iteration))
                                            <a href="{{ $picture['url'] }}" target="_blank" class="mt-3 mb-2 block w-fit max-sm:-ms-10 max-sm:w-[calc(100%+2.5rem)] xl:mt-0 xl:w-96 xl:flex-none"><img src="{{ $picture['url'] }}" width="{{ $picture['width'] }}" height="{{ $picture['height'] }}" loading="lazy" decoding="async" alt="{{ __('Picture for step :number. It opens larger.', ['number' => $loop->iteration]) }}" class="h-auto max-w-full max-sm:w-full rounded-xl border-[1.5px] border-line"></a>
                                        @endif
                                    </span></li>
                                @endforeach
                            </ol>
                            @isset($topic['note']) <p class="note mt-4">{{ App\Support\HowTo::text($topic['note']) }}</p> @endisset
                            @isset($topic['page']) <p class="mt-4"><a class="link inline-flex min-h-11 items-center" href="{{ route($topic['page']) }}">{{ __('Open this page') }}</a></p> @endisset
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</div>
</x-page>
