<x-admin :title="__('Removed people')" :intro="__('People who were taken out of the record. You can put them back, with their parents, other names and old suggestions.')" :$done :$problem>
    @if ($removed->isEmpty())
        <p class="note max-w-2xl">{{ __('Nobody has been removed. To remove someone who was added by mistake, open their page.') }}</p>
    @endif
    <ul class="max-w-2xl space-y-4">
        @foreach ($removed as $one)
            <li class="card flex flex-wrap items-center justify-between gap-3" wire:key="{{ $one->id }}">
                <p><span class="font-semibold"><bdi>{{ $one->name }}</bdi></span> <span class="text-soft">({{ __('Record number') }} <bdi>{{ $one->record_no }}</bdi>)</span>
                    <span class="block text-sm text-soft"><bdi>{{ $one->at->timezone(config('family.timezone'))->format('d/m/Y H:i') }}</bdi>, <bdi>{{ $who[$one->user_id] ?? __('The system') }}</bdi></span></p>
                <button class="button-plain" wire:click="putBack({{ $one->id }})" wire:loading.attr="disabled">{{ __('Put back') }}<span class="sr-only"> {{ $one->name }}</span></button>
                <details class="w-full border-t border-line pt-2" wire:ignore.self>
                    <summary class="link min-h-11 cursor-pointer py-2">{{ __('Erase for good') }}</summary>
                    <form wire:submit="erase({{ $one->id }})" class="space-y-3">
                        <p>{{ __('Do this when a relative asks for their name to be erased. The history forgets it too, and nobody can put it back. Backups made before still hold it.') }}</p>
                        <div class="max-w-sm"><x-input name="password" id="password-{{ $one->id }}" type="password" :label="__('Password, to be sure it is you')" wire:model="password" autocomplete="current-password" required /></div>
                        <button class="button">{{ __('Erase for good') }}</button>
                    </form>
                </details>
            </li>
        @endforeach
    </ul>
</x-admin>
