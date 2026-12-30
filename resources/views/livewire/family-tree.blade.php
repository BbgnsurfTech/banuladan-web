<div class="mx-auto max-w-5xl px-4 py-10 md:py-14">
    <h1>{{ __('Family tree') }}</h1>
    <p class="mt-3 max-w-xl">{{ __('Press a name to see the children. Press the arrow beside it to open that person\'s page.') }}</p>
    @if (auth()->user()->person_id)
        <p class="mt-4"><button class="button-plain" wire:click="showMe">{{ __('Show where I am') }}</button></p>
    @endif
    @if ($top)
        <ul class="mt-6"><x-branch :person="$top" :$children :$open :$marked :path="[]" /></ul>
    @else
        <p class="note mt-6">{{ __('There are no names in the record yet.') }}</p>
    @endif
    <script>document.querySelector('[data-marked]')?.scrollIntoView({ block: 'center' })</script>
</div>
