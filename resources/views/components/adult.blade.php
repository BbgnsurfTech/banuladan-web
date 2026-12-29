<div>
    <label class="flex min-h-11 items-center gap-3"><input type="checkbox" wire:model="adult" class="size-5 shrink-0"> {{ __('I am 18 or older') }}</label>
    @error('adult') <p class="error">{{ __('Accounts are for people aged 18 or older.') }}</p> @enderror
</div>
