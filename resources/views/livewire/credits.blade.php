<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <h1>{{ __('Credits') }}</h1>
        <p class="mt-3 max-w-2xl text-lg">{{ __('These people helped with the family book, the family record and this site. Thank you to each of them.') }}</p>
    </div>
</section>
<x-relief />
<div class="mx-auto max-w-page px-4 py-10">
    @forelse ($parts as $part => $credits)
        <section @class(['mt-10' => ! $loop->first])>
            <h2>{{ App\Enums\CreditPart::from($part)->label() }}</h2>
            <ul class="mt-4 grid gap-4 md:grid-cols-2">
                @foreach ($credits as $credit)
                    <li class="card">
                        <p class="text-lg font-semibold wrap-anywhere"><bdi>{{ $credit->name }}</bdi></p>
                        @if ($work = $credit->work()) <p class="mt-1 text-soft wrap-anywhere"><bdi lang="{{ $work[0] }}">{{ $work[1] }}</bdi></p> @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <p class="note max-w-xl">{{ __('Nobody is written here yet.') }}</p>
    @endforelse
    @if ($parts->isNotEmpty()) <p class="note mt-10 max-w-2xl">{{ __('Others helped too, and their names are not written here. Thank you to all of them.') }}</p> @endif
    <p class="mt-4 max-w-2xl text-soft">{{ __('Is someone missing, or should a name not be here? Tell an administrator.') }}</p>
    @if (auth()->user()?->isAdmin()) <p class="mt-4"><a class="button-plain" href="{{ route('admin.credits') }}">{{ __('Change the credits') }}</a></p> @endif
</div>
</div>
