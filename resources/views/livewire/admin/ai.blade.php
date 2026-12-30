<x-admin :title="__('AI help')" :intro="__('Connect the site to Claude, the AI of Anthropic, with your own key.')" :$done :$problem>
    <div class="grid items-start gap-8 xl:grid-cols-[minmax(0,1fr)_20rem]">
        <form wire:submit="save" class="panel space-y-5">
            <p>@if ($end) <strong>{{ __('Connected') }}.</strong> {{ __('The key ends in :end.', ['end' => $end]) }} @else <strong>{{ __('Not connected') }}.</strong> @endif</p>
            <x-input name="key" type="password" :label="$end ? __('New key (leave empty to keep the one saved)') : __('Key')" wire:model="key" autocomplete="off" dir="ltr" />
            <x-select name="model" :label="__('Model')" :options="$models" wire:model="model" />
            <p class="text-soft">{{ __('Claude Opus gives the best answers. Claude Haiku costs the least.') }}</p>
            <div class="flex flex-wrap gap-3">
                <button class="button" wire:loading.attr="disabled">{{ __('Test and save') }}</button>
                @if ($chosen) <button type="button" class="button-plain" wire:click="forget" wire:confirm="{{ __('Remove the key from the site?') }}">{{ __('Remove') }}</button> @endif
            </div>
        </form>
        <section class="card space-y-3">
            <h2>{{ __('Good to know') }}</h2>
            <p>{{ __('You make the key on') }} <a class="link" href="https://platform.claude.com/settings/keys" rel="noopener" target="_blank" dir="ltr">platform.claude.com</a>. {{ __('Anthropic charges that account for each use.') }}</p>
            <p>{{ __('For now the AI only translates your words on the front page, when you press the button there. It gets nothing from the family record.') }}</p>
            <p>{{ __('The key is stored encrypted and is never shown again.') }}</p>
        </section>
    </div>
</x-admin>
