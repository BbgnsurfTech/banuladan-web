<div>
    @if ($question)
        <section class="border-b-4 border-clay bg-tint" aria-label="{{ __('A short question') }}">
            <div class="mx-auto flex max-w-page flex-wrap items-center gap-x-6 gap-y-3 px-4 py-4">
                @if ($question === 'employment')
                    <form wire:submit="saveEmployment" class="flex flex-1 flex-wrap items-end gap-x-6 gap-y-3">
                        <div class="min-w-60 flex-1"><x-employment wire:model="employment" /></div>
                        <div class="flex items-center gap-3">
                            <button class="button">{{ __('Save') }}</button>
                            <button type="button" class="link min-h-11 cursor-pointer" wire:click="later">{{ __('Later') }}</button>
                        </div>
                    </form>
                @elseif ($question === 'book')
                    <p class="min-w-60 flex-1">{{ __('The family book now shows faces, and your picture will be printed in it. Relatives buy the book and pass it on. If you do not want this, press “Leave my picture out”.') }} @if (auth()->user()->profile->audience('picture') !== App\Enums\Audience::Members) <strong>{{ __('This is so although you chose that not every member may see it on the site.') }}</strong> @endif</p>
                    <div class="flex flex-wrap items-center gap-3">
                        <button type="button" class="button" wire:click="book(true)">{{ __('That is fine') }}</button>
                        <button type="button" class="button-plain" wire:click="book(false)">{{ __('Leave my picture out') }}</button>
                    </div>
                @endif
            </div>
        </section>
    @endif
</div>
