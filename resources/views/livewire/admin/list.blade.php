<x-admin :title="__('Import a family list')" :intro="__('Add many names at once from a CSV file. The site checks the file first and makes a backup before it adds anything.')" :$done :$problem>
    <form wire:submit="check" class="panel max-w-2xl space-y-5">
        <div>
            <label for="file" class="mb-1 block font-semibold">{{ __('CSV file') }}</label>
            <input id="file" type="file" accept=".csv,text/csv" class="field" wire:model="file">
            @error('file') <p class="error" role="alert">{{ $message }}</p> @enderror
        </div>
        <x-tick :label="__('Also change people who are already recorded')" :help="__('Their old values stay in the history.')" wire:model.live="update" />
        <button class="button" wire:loading.attr="disabled">{{ __('Check the file') }}</button>
        <p class="text-soft">{{ __('The columns are explained in the README on GitHub. Only record_id and name are required.') }}</p>
    </form>
    @if ($result)
        <section class="card mt-8 max-w-2xl" role="status">
            <h2>{{ $result['ok'] ? __('The file is right') : __('Please correct these first') }}</h2>
            @foreach ($result['errors'] as $line) <p class="mt-1"><bdi lang="en">{{ $line }}</bdi></p> @endforeach
            @if ($result['ok'])
                <p class="mt-2">{{ __('New people: :count', ['count' => $result['added']]) }}</p>
                @if ($result['differences'])
                    <p class="mt-2">{{ $update ? __('These differ from the record and will be changed:') : __('These differ from the record and stay as they are:') }}</p>
                    <ul class="mt-2 max-h-72 overflow-auto text-sm">@foreach ($result['differences'] as $line) <li class="py-1"><bdi lang="en">{{ $line }}</bdi></li> @endforeach</ul>
                @endif
                @if ($result['added'] || ($update && $result['differences'])) <button class="button mt-5" wire:click="import" wire:loading.attr="disabled">{{ __('Import it') }}</button> @endif
            @endif
        </section>
    @endif
</x-admin>
