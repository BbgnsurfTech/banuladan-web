<div>
    @if ($question)
        <section class="border-b-4 border-clay bg-tint" aria-label="{{ __('A short question') }}">
            <div class="mx-auto flex max-w-page flex-wrap items-center gap-x-6 gap-y-3 px-4 py-4">
                @if ($question === 'book')
                    <p class="min-w-60 flex-1">{{ __('The family book can now show faces. May it print your picture? Relatives buy the book and pass it on.') }}</p>
                    <div class="flex flex-wrap items-center gap-3">
                        <button type="button" class="button" wire:click="book(true)">{{ __('Yes, print it') }}</button>
                        <button type="button" class="button-plain" wire:click="book(false)">{{ __('No') }}</button>
                        <button type="button" class="link min-h-11 cursor-pointer" wire:click="later">{{ __('Later') }}</button>
                    </div>
                @endif
            </div>
        </section>
    @endif
</div>
