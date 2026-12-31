<x-admin :title="__('Updates')" :intro="__('New versions come from GitHub, only after all their tests have passed.')" :$done :$problem>
    @if (($last['result'] ?? null) === 'done' && $last['version'] === $installed['version']) <p class="note mb-6 font-semibold">{{ __('Version :version is installed.', ['version' => $last['version']]) }}</p> @endif
    @if (($last['result'] ?? null) === 'undone')
        <div class="mb-6 rounded-lg border-2 border-hot p-4"><p class="font-semibold">{{ __('Version :version could not be installed. The site is back on the version before, and the record is safe.', ['version' => $last['version']]) }}</p>
            <p class="mt-1 text-sm text-soft"><bdi lang="en">{{ $last['reason'] ?? '' }}</bdi></p></div>
    @endif
    <section class="panel" data-whole x-data="{ step: 0, async go() {
        for (const [i, name] of ['prepare', 'backup', 'fetch'].entries()) { this.step = i + 1; if (! await $wire[name]()) { this.step = 0; return } }
        this.step = 4; this.$refs.install.submit()
    } }" x-on:beforeunload.window="step && step < 4 && $event.preventDefault()">
        <dl class="grid gap-6 sm:grid-cols-2">
            <div><dt class="text-soft">{{ __('On this site') }}</dt><dd class="display text-2xl"><bdi>{{ $installed['version'] }}</bdi></dd></div>
            <div><dt class="text-soft">{{ __('Newest on GitHub') }}</dt><dd class="display text-2xl">@if ($known) <bdi>{{ $known['version'] }}</bdi> @else {{ __('Not checked yet') }} @endif</dd></div>
        </dl>
        @if ($known) <p class="mt-3 text-sm text-soft">{{ __('Last checked') }}: <bdi>{{ Illuminate\Support\Carbon::parse($known['checked_at'])->timezone(config('family.timezone'))->format('d/m/Y H:i') }}</bdi></p> @endif
        @if ($obstacles)
            <div class="note mt-5" role="alert"><p class="font-semibold">{{ __('The update cannot start:') }}</p><ul class="mt-1 list-disc ps-5">@foreach ($obstacles as $text) <li>{{ $text }}</li> @endforeach</ul></div>
        @endif
        <div class="mt-6 flex flex-wrap gap-3" x-show="! step">
            @if ($new) <button type="button" class="button" @click="go()">{{ __('Install version :version', ['version' => $new['version']]) }}</button> @endif
            <button type="button" class="{{ $new ? 'button-plain' : 'button' }}" wire:click="check" wire:loading.attr="disabled" wire:target="check">{{ __('Check for a new version') }}</button>
        </div>
        <div x-show="step" x-cloak role="status" class="mt-6">
            <p class="font-semibold">{{ __('Please keep this page open. It takes a few minutes.') }}</p>
            <ol class="mt-3 space-y-2">
                @foreach ([__('Checking the site'), __('Making a backup'), __('Fetching the new version from GitHub'), __('Installing it, and testing that the site answers')] as $i => $text)
                    <li class="flex items-center gap-3" :class="step < {{ $i + 1 }} && 'text-soft'"><span class="inline-flex size-7 items-center justify-center rounded-full border-2 border-teal text-sm font-bold" :class="step > {{ $i + 1 }} && 'bg-teal text-white'"><span x-text="step > {{ $i + 1 }} ? '✓' : '{{ $i + 1 }}'"></span></span>{{ $text }}<span x-show="step === {{ $i + 1 }}">...</span></li>
                @endforeach
            </ol>
        </div>
        <form method="post" action="{{ route('admin.updates.install') }}" x-ref="install" hidden>@csrf</form>
    </section>
    @if ($new && $new['changes'])
        <h2 class="mt-10">{{ __('What is new') }}</h2>
        <ul class="mt-3 list-disc space-y-1 ps-5" lang="en" dir="ltr">@foreach ($new['changes'] as $text) <li>{{ $text }}</li> @endforeach</ul>
    @endif
    <section class="mt-10 max-w-2xl"><h2>{{ __('How it works') }}</h2>
        <p class="mt-2">{{ __('A backup is made first. Visitors see for a moment that the site is being updated. If the new version does not start well, the site goes back to the old one by itself.') }}</p></section>
</x-admin>
