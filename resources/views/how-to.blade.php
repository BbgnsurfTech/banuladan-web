<x-page :title="__('How to')">
<div class="mx-auto grid max-w-page items-start gap-x-12 gap-y-8 px-4 py-8 md:py-12 lg:grid-cols-[18rem_minmax(0,1fr)]">
    <div class="lg:col-start-2">
        <h1>{{ __('How to') }}</h1>
        <p class="mt-3 max-w-2xl text-lg text-soft">{{ __('Short steps for the work you do on this site.') }}</p>
    </div>
    <nav aria-label="{{ __('In this guide') }}" class="rounded-xl border-t-[6px] border-clay bg-tint p-4 lg:sticky lg:top-24 lg:row-span-2 lg:row-start-1 lg:max-h-[calc(100vh-7rem)] lg:overflow-y-auto">
        @foreach ($parts as $part)
            <p @class(['px-2 font-semibold', 'mt-4' => ! $loop->first])>{{ $part['title'] }}</p>
            <ul>
                @foreach ($part['topics'] as $id => $topic)
                    <li><a href="#{{ $id }}" class="block rounded-lg px-2 py-2 hover:bg-page">{{ $topic['title'] }}</a></li>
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
                        <article id="{{ $id }}" class="card scroll-mt-24 target:border-clay">
                            <h3 class="text-xl font-semibold">{{ $topic['title'] }}</h3>
                            <ol class="mt-4 space-y-3">
                                @foreach ($topic['steps'] as $step)
                                    <li class="flex gap-3"><span class="inline-flex size-7 flex-none items-center justify-center rounded-full bg-teal text-sm font-bold text-white" aria-hidden="true">{{ $loop->iteration }}</span><span class="min-w-0 pt-0.5">{{ App\Support\HowTo::text($step) }}</span></li>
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
