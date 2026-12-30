<x-admin :title="__('AI help')" :intro="__('Connect the site to the AI service you use, with your own key.')" :$done :$problem>
    <div class="grid items-start gap-8 xl:grid-cols-[minmax(0,1fr)_20rem]">
        <form wire:submit="save" class="panel space-y-5">
            <p class="wrap-anywhere">@if ($saved) <strong>{{ __('Connected') }}.</strong> <bdi>{{ $saved['name'] }}</bdi>, <bdi dir="ltr">{{ $saved['model'] }}</bdi>. {{ __('The key ends in :end.', ['end' => $saved['end']]) }} @else <strong>{{ __('Not connected') }}.</strong> @endif</p>
            <x-select name="provider" :label="__('AI service')" :options="$names" wire:model.live="provider" />
            @if ($provider === 'other')
                <div>
                    <x-input name="url" type="url" :label="__('Address of the service')" wire:model="url" autocomplete="off" placeholder="https://api.example.com/v1" />
                    <p class="mt-2 text-soft">{{ __('It has to answer in the same way as OpenAI. Leave out /chat/completions at the end.') }}</p>
                </div>
            @endif
            <x-input name="key" type="password" :label="$same ? __('New key (leave empty to keep the one saved)') : __('Key')" wire:model="key" autocomplete="off" dir="ltr" />
            <div wire:key="model-{{ $provider }}">
                <x-input name="model" :label="__('Model')" wire:model="model" list="models" autocomplete="off" spellcheck="false" />
                <datalist id="models">@foreach ($models as $name)<option value="{{ $name }}"></option>@endforeach</datalist>
                <button type="button" class="link mt-1 min-h-11 cursor-pointer" wire:click="findModels" wire:loading.attr="disabled">{{ __('List the models of this service') }}</button>
                @if ($provider === 'openrouter') <p class="text-soft">{{ __('With openrouter/auto, OpenRouter chooses a fitting model each time.') }}</p> @endif
            </div>
            <div class="flex flex-wrap gap-3">
                <button class="button" wire:loading.attr="disabled">{{ __('Test and save') }}</button>
                @if ($chosen) <button type="button" class="button-plain" wire:click="forget" wire:confirm="{{ __('Remove the key from the site?') }}">{{ __('Remove') }}</button> @endif
            </div>
        </form>
        <section class="card space-y-3">
            <h2>{{ __('Good to know') }}</h2>
            @if ($keys) <p>{{ __('You make the key on') }} <a class="link" href="{{ $keys }}" rel="noopener" target="_blank" dir="ltr">{{ parse_url($keys, PHP_URL_HOST) }}</a>. {{ __('The service charges that account for each use, also for the short test.') }}</p> @endif
            <p>{{ __('For now the AI only translates your words on the front page, when you press the button there. It gets nothing from the family record.') }}</p>
            <p>{{ __('The key is stored encrypted and is never shown again. It is only sent to the service you chose.') }}</p>
        </section>
    </div>
</x-admin>
