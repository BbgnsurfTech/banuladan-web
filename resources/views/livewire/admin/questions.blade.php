<x-admin :title="__('Questions about the record')" :intro="__('Bring in a list of questions that only the family can answer. Members answer them in the records office.')" :$done :$problem>
    <dl class="mb-8 grid max-w-2xl grid-cols-3 gap-4">
        @foreach ([__('Open') => $open, __('To settle') => $answered, __('Settled') => $closed] as $text => $count)
            <div class="card flex flex-col-reverse justify-end p-4!"><dt class="text-sm text-soft">{{ $text }}</dt><dd class="display text-3xl">{{ number_format($count) }}</dd></div>
        @endforeach
    </dl>
    @if (config('family.office'))
        <p class="mb-8"><a class="button-plain" href="{{ route('records') }}">{{ __('Open the records office') }}</a></p>
    @else
        <p class="note mb-8 max-w-2xl">{{ __('The records office is switched off, so nobody sees the questions.') }} <a class="link" href="{{ route('admin.parts') }}">{{ __('Parts of the site') }}</a></p>
    @endif
    <form wire:submit="check" class="panel max-w-2xl space-y-5">
        <h2>{{ __('Bring in a list of questions') }}</h2>
        <div>
            <label for="file" class="mb-1 block font-semibold">{{ __('CSV file') }}</label>
            <input id="file" type="file" accept=".csv,text/csv" class="field" wire:model="file">
            @error('file') <p class="error" role="alert">{{ $message }}</p> @enderror
        </div>
        <button class="button" wire:loading.attr="disabled">{{ __('Check the file') }}</button>
        <p class="text-soft">{{ __('Checking changes nothing. A list can come again with better words: the answers stay.') }}</p>
    </form>
    @if ($result)
        <section class="card mt-8 max-w-2xl" role="status">
            <h2>{{ $result['ok'] ? __('The file is right') : __('Please correct these first') }}</h2>
            @foreach ($result['errors'] as $line) <p class="mt-1">{{ $line }}</p> @endforeach
            @if ($result['ok'])
                <dl class="mt-4 grid grid-cols-3 gap-4">
                    @foreach ([__('New questions') => $result['new'], __('Already there') => $result['known'], __('Already settled') => $result['settled']] as $text => $count)
                        <div class="flex flex-col-reverse justify-end"><dt class="text-sm text-soft">{{ $text }}</dt><dd class="display text-3xl">{{ number_format($count) }}</dd></div>
                    @endforeach
                </dl>
                <button class="button mt-6" wire:click="apply" wire:loading.attr="disabled">{{ __('Put them in the records office') }}</button>
            @endif
        </section>
    @endif
</x-admin>
