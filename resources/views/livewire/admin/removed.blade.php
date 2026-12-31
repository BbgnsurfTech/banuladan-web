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
            </li>
        @endforeach
    </ul>
</x-admin>
