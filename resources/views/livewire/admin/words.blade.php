<x-admin :title="__('Words for relatives')" :intro="__('The relationship page shows these words next to the English ones. Leave a word empty to show only the English.')" :$done>
    <form wire:submit="save" class="panel max-w-2xl space-y-5">
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach ($labels as $key => $label)
                <x-input name="words.{{ $key }}" :$label wire:model="words.{{ $key }}" maxlength="40" />
            @endforeach
        </div>
        <button class="button">{{ __('Save') }}</button>
    </form>
</x-admin>
