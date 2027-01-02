<form wire:submit="saveBook" class="panel space-y-5" id="in-book">
    <p>{{ __('The family book shows the faces of members, with a few words about each. Your picture is printed in it, also when only some relatives may see it on the site, unless you take the mark away here. Relatives buy the book, print it and pass it on.') }}</p>
    <label class="flex min-h-11 items-center gap-3"><input type="checkbox" wire:model="in_book" class="size-5 shrink-0"> {{ __('Print my picture and these words in the family book') }}</label>
    <x-input name="brief" :label="__('A few words for the book, for example your work and your town')" wire:model="brief" dir="auto" maxlength="160" autocomplete="off" />
    <p class="text-soft">{{ __('You can change your mind at any time, but a book that is already printed stays as it is.') }}</p>
    <button class="button">{{ __('Save') }}</button>
</form>
