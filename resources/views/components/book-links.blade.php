@props(['person'])
{{-- The page fetches the book itself and then offers to keep it, because an installed iPhone app would open the file with no way back. See "book" in resources/js/app.js. --}}
<div x-data="book(@js([
        'down' => __('It went to your downloads. Look there for :name.'),
        'kept' => __('Saved as :name, in the place you chose.'),
        'shared' => __('If you chose “Save to Files”, you find it in the app Files.'),
        'lost' => __('The book did not arrive. Check your internet connection and try again.'),
        'failed' => __('That did not work'),
        'errors' => [429 => __('That was too often in a short time. Wait a minute and try again.'), 503 => __('The site is being updated. Try again in a few minutes.')],
    ]))" class="mt-4">
    <p class="flex flex-wrap gap-3" x-on:click="get">
        <a class="button-plain aria-disabled:opacity-60" download :aria-disabled="making" href="{{ route('branches.book', $person) }}">{{ __('Download the PDF') }}</a>
        <a class="button-plain aria-disabled:opacity-60" download :aria-disabled="making" href="{{ route('branches.book', [$person, 'large' => 1]) }}">{{ __('In large letters') }}</a>
    </p>
    <div wire:ignore x-ref="box" class="scroll-mb-28">
        <div x-show="making" x-cloak class="note mt-4">
            <div class="flex items-center gap-3">
                <span class="size-6 shrink-0 animate-spin rounded-full border-3 border-line border-t-teal motion-reduce:animate-none" aria-hidden="true"></span>
                <p class="grow font-semibold"><span role="status" x-text="making ? (part ? @js(__('Your book is coming')) : @js(__('Your book is being made'))) : ''"></span> <bdi dir="ltr" x-show="part" x-text="part + '%'"></bdi></p>
                <button type="button" class="link min-h-11 cursor-pointer" x-on:click="stop">{{ __('Cancel') }}</button>
            </div>
            <p class="mt-1 text-soft">{{ __('A big family can take a minute or two. Please keep this page open.') }}</p>
        </div>
        <div x-show="file" x-cloak class="note mt-4">
            <p class="font-semibold" role="status" x-text="file ? @js(__('Your book is ready.')) : ''"></p>
            <p class="text-soft"><bdi dir="ltr" class="wrap-anywhere" x-text="file?.name"></bdi> <bdi dir="ltr" class="whitespace-nowrap" x-text="size"></bdi></p>
            <div class="mt-3 flex flex-wrap gap-3">
                <button type="button" class="button" x-show="! apple" x-on:click="save">{{ __('Save') }}</button>
                <button type="button" :class="apple ? 'button' : 'button-plain'" x-show="sharing" x-on:click="share"><span x-text="apple ? @js(__('Save or share')) : @js(__('Share'))"></span></button>
            </div>
            <p class="mt-3" x-show="apple && ! told">{{ __('To keep it, press the button and choose “Save to Files”. There you can also print it or send it to someone.') }}</p>
            <p class="wrap-anywhere" :class="told && 'mt-3'" role="status" x-text="told"></p>
        </div>
        <p class="error" role="alert" x-text="wrong"></p>
    </div>
</div>
