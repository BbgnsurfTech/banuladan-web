<x-admin :title="__('AI help')" :intro="__('Connect the site to the AI service you use, with your own key.')" :$done :$problem>
    <div class="grid items-start gap-8 xl:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="space-y-8">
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
        @if ($saved)
            <form wire:submit="saveAsking" class="panel space-y-5">
                <h2>{{ __('Help for members') }}</h2>
                <x-tick :label="__('Members can use :helper, the AI helper', ['helper' => App\Support\Assistant::name()])" :help="__('On the page Ask, the site looks in the record and works out relationships itself, and the AI only puts the answer into words. In Family life, the AI can write an announcement from the facts that a member gives.')" wire:model="ask" />
                <x-tick :label="__('Show :helper as a round button on every page', ['helper' => App\Support\Assistant::name()])" :help="__('Pressing it opens the chat over the page. Without it, members find the chat in the menu.')" wire:model="ask_button" />
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-input name="helper" :label="__('Name of the AI helper')" wire:model="helper" maxlength="30" required />
                    <x-input name="helper_ajami" :label="__('The same name in Ajami')" wire:model="helper_ajami" maxlength="30" dir="rtl" lang="ha-Arab" />
                </div>
                <p class="text-soft">{{ __('Members see this name on the page Ask and wherever the AI helps. The site also tells them that it is an AI and not a relative.') }}</p>
                <x-input name="ask_limit" type="number" min="1" max="500" :label="__('Questions and drafts for each member on one day')" wire:model="ask_limit" inputmode="numeric" required />
                <div>
                    <x-input name="ask_limit_all" type="number" min="0" max="100000" :label="__('For all members together on one day (0 is without a limit)')" wire:model="ask_limit_all" inputmode="numeric" required />
                    <p class="mt-2 text-soft">{{ __('This keeps the cost down. In the last day members used the AI :count times.', ['count' => number_format($used)]) }}</p>
                </div>
                <div>
                    <x-input name="ask_keep" type="number" min="0" max="3650" :label="__('Days to keep the conversations of a member (0 keeps none)')" wire:model="ask_keep" inputmode="numeric" required />
                    <p class="mt-2 text-soft">{{ __('Only the member can read them. When a member asks the same again, the earlier answer opens and the AI is not paid again.') }}</p>
                </div>
                <button class="button">{{ __('Save') }}</button>
            </form>
        @endif
        </div>
        <section class="card space-y-3">
            <h2>{{ __('Good to know') }}</h2>
            @if ($keys) <p>{{ __('You make the key on') }} <a class="link" href="{{ $keys }}" rel="noopener" target="_blank" dir="ltr">{{ parse_url($keys, PHP_URL_HOST) }}</a>. {{ __('The service charges that account for each use, also for the short test.') }}</p> @endif
            <p>{{ __('The AI translates your words on the front page when you press the button there, answers members on the page Ask, and writes drafts of announcements in Family life.') }}</p>
            <p>{{ __('For a question it gets the question, and the names and family links that the site looked up for it. It never gets contact details, dates, who is living, or a hidden name.') }}</p>
            <p>{{ __('The key is stored encrypted and is never shown again. It is only sent to the service you chose.') }}</p>
        </section>
    </div>
</x-admin>
