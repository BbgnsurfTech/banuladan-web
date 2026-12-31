<x-admin :title="__('Men and women')" :intro="__('Mark many people as men or women at once, so that the site can say uncle or aunt, son or daughter. Only people who are not marked yet are filled in.')" :$done :$problem>
    <form wire:submit="check" class="panel max-w-2xl space-y-5">
        <div>
            <label for="file" class="mb-1 block font-semibold">{{ __('CSV file') }}</label>
            <input id="file" type="file" accept=".csv,text/csv" class="field" wire:model="file">
            @error('file') <p class="error" role="alert">{{ $message }}</p> @enderror
        </div>
        <button class="button" wire:loading.attr="disabled">{{ __('Check the file') }}</button>
        <p class="text-soft">{{ __('The file needs the columns "record_no", "name" and "sex". Checking changes nothing.') }}</p>
    </form>
    @if ($result)
        <section class="card mt-8 max-w-2xl" role="status">
            <h2>{{ $result['ok'] ? __('The file is right') : __('Please correct these first') }}</h2>
            @foreach ($result['errors'] as $line) <p class="mt-1">{{ $line }}</p> @endforeach
            @if ($result['ok'])
                <dl class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-4">
                    @foreach ([__('Will be marked as men') => $result['men'], __('Will be marked as women') => $result['women'], __('Will be corrected') => count($result['correct']), __('Already right') => $result['same']] as $text => $count)
                        <div class="flex flex-col-reverse justify-end"><dt class="text-sm text-soft">{{ $text }}</dt><dd class="display text-3xl">{{ number_format($count) }}</dd></div>
                    @endforeach
                </dl>
                @if ($result['correct'])
                    <h3 class="mt-6 font-semibold">{{ __('These marks will be corrected') }}</h3>
                    <ul class="mt-1 max-h-72 overflow-auto">@foreach ($result['correct'] as $no => $one) <li class="py-1"><bdi>{{ $one['name'] }}</bdi> (<bdi>{{ $no }}</bdi>): {{ $one['sex'] === 'm' ? __('Male') : __('Female') }}</li> @endforeach</ul>
                @endif
                @if ($result['left'])
                    <h3 class="mt-6 font-semibold">{{ __('These stay as they are: :count', ['count' => count($result['left'])]) }}</h3>
                    <ul class="mt-1 max-h-72 overflow-auto">@foreach (array_slice($result['left'], 0, 200) as $one) <li class="py-1"><bdi>{{ $one['name'] }}</bdi> (<bdi>{{ $one['no'] }}</bdi>): {{ $one['why'] }}</li> @endforeach</ul>
                @endif
                @if ($result['men'] || $result['women'] || $result['correct'])
                    <button class="button mt-6" wire:click="apply" wire:loading.attr="disabled">{{ __('Mark them') }}</button>
                    <p class="mt-2 text-soft">{{ __('A backup is made first, and you can take it back below.') }}</p>
                @else
                    <p class="mt-6">{{ __('There is nothing left to mark.') }}</p>
                @endif
            @endif
        </section>
    @endif
    @if ($used->isNotEmpty())
        <h2 class="mt-12">{{ __('Lists used so far') }}</h2>
        <ul class="mt-4 max-w-2xl space-y-4">
            @foreach ($used as $list)
                <li class="card flex flex-wrap items-center justify-between gap-3" wire:key="{{ $list['key'] }}">
                    <p><span class="font-semibold"><bdi>{{ $list['at']->timezone(config('family.timezone'))->format('d/m/Y H:i') }}</bdi></span>
                        <span class="block text-sm text-soft">{{ __(':count people marked', ['count' => number_format($list['people'])]) }}, <bdi>{{ $who[$list['user_id']] ?? __('The system') }}</bdi></span></p>
                    @if ($list['back'])
                        <button class="button-plain" wire:click="takeBack('{{ $list['key'] }}')" wire:loading.attr="disabled" wire:confirm="{{ __('Take this list back for :count people? Anyone who was changed after it stays as they are.', ['count' => number_format($list['back'])]) }}">{{ __('Take it back') }}</button>
                    @else
                        <p class="text-soft">{{ __('Taken back') }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</x-admin>
