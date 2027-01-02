<form wire:submit="{{ $shown->isEmpty() ? 'read' : 'add' }}" class="mt-6 space-y-4 rounded-2xl bg-tint p-4">
    <h3 class="text-xl font-semibold">{{ __('Tell it in your own words') }}</h3>
    <p>{{ __('Write what you do, what you studied and what you can do, in any language. :helper, the AI helper, puts it in the right places, and you choose what is saved.', ['helper' => App\Support\Assistant::name()]) }}</p>
    <x-draft-note :from="$draftFrom" class="bg-page!" />
    <x-textarea name="words" :label="__('About my work and skills')" rows="4" wire:model="words" maxlength="2000" :placeholder="__('For example: I am a nurse at a hospital in Katsina since 2015. I studied nursing, and I speak Arabic.')" />
    @if ($shown->isEmpty())
        <button class="button">{{ __('Put it in the right places') }}</button>
    @else
        <fieldset>
            <legend class="font-semibold">{{ __('What should be saved?') }}</legend>
            <ul class="mt-2 divide-y divide-line border-y border-line">
                @foreach ($shown as $key => $talent)
                    @php($unclear = $talent->kind === 'education' && ! $talent->level)
                    <li class="flex flex-wrap items-start gap-x-5 py-2" wire:key="{{ $key }}">
                        <label class="flex min-w-52 flex-1 cursor-pointer items-start gap-3 py-1">
                            <input type="checkbox" class="mt-1 size-5 flex-none accent-teal" wire:model="keep.{{ $key }}" @disabled($unclear)>
                            <span class="min-w-0"><span class="block text-sm text-soft">{{ ['work' => __('Work'), 'education' => __('Education'), 'skill' => __('Skill')][$talent->kind] }}, {{ $talent->field->label() }}</span>
                                <x-talent :$talent />
                                @if ($unclear) <span class="block text-sm font-semibold">{{ __('The level is missing. Press Change to choose it.') }}</span> @endif</span>
                        </label>
                        <button type="button" class="link min-h-11 cursor-pointer" wire:click="correct('{{ $key }}')">{{ __('Change') }}<span class="sr-only"> {{ $talent->name }}</span></button>
                    </li>
                @endforeach
            </ul>
            @error('keep') <p class="error" role="alert">{{ $message }}</p> @enderror
        </fieldset>
        <x-select name="audience" id="tell-audience" :label="__('Who sees it')" :options="collect(App\Enums\Audience::cases())->mapWithKeys(fn ($a) => [$a->value => $a->label()])->all()" wire:model="audience" />
        <div class="flex flex-wrap items-center gap-4">
            <button class="button">{{ __('Save what is marked') }}</button>
            <button type="button" class="link min-h-11 cursor-pointer" wire:click="read">{{ __('Read my words again') }}</button>
        </div>
    @endif
    <x-draft :parts="['words', 'keep', 'audience']" :kept="$draftFrom" />
    <p class="text-sm text-soft">{{ $service ? __('Your words are sent to :service, an AI service outside this site. Your name is not sent with them.', ['service' => $service]) : __('Your words are sent to an AI service outside this site. Your name is not sent with them.') }}</p>
</form>
