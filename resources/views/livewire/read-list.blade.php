<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <p class="app:hidden"><a class="back" href="{{ $person ? route('people.show', $person) : route('records') }}">{{ $person ? __('Back to :name', ['name' => $person->displayName()]) : __('Back to the records office') }}</a></p>
        <h1 class="mt-2">{{ $person ? __('Family list for :name', ['name' => $person->displayName()]) : __('Add a family list') }}</h1>
        <p class="mt-3 max-w-2xl text-lg">{{ __(':helper, the AI helper, copies the names from your list, and the site compares them with the record. You look them over, and a custodian decides. Nothing enters the tree before that.', ['helper' => App\Support\Assistant::name()]) }}</p>
    </div>
</section>
<div class="mx-auto max-w-3xl px-4 py-10">
@if (! $person)
    <div class="panel">
        <h2>{{ __('Whose family is on the list?') }}</h2>
        <p class="mt-2 mb-4">{{ __('Choose the father or mother at the top of the list. The children, wives and grandchildren on it are then placed under them.') }}</p>
        <livewire:person-picker wire:model.live="head" :label="__('Find them in the record')" />
    </div>
@else
    <x-draft-note :from="$draftFrom" class="mb-6" />
    @if ($waiting) <p class="note mb-6">{{ __('Another suggestion with names for this family is already waiting for a custodian. Do not send the same names twice.') }}</p> @endif

    @if ($reads)
        <details class="panel" wire:ignore.self @if (! $rows || $problem !== '' || $errors->hasAny(['text', 'photo'])) open @endif wire:key="reader-{{ count($rows) }}">
            <summary class="flex min-h-11 cursor-pointer items-center text-xl font-semibold">{{ $rows ? __('Add another page of the list') : __('Your list') }}</summary>
            <form wire:submit="read" class="mt-4 space-y-5" x-data="{ sending: 0 }" @photo-start="sending++" @photo-end="sending--">
                <x-textarea name="text" :label="__('Paste or write the list')" rows="8" wire:model="text" maxlength="12000" />
                <x-photo name="photo" :label="__('Or a photograph of it')" :longest="2000" :help="__('Take it from straight above, in good light, one page at a time. The site does not keep the photograph.')" />
                <p class="rounded-2xl bg-tint p-4">{{ $service ? __('The list and the photograph are sent to :service, an AI service outside this site. Leave out phone numbers, addresses and anything that should stay in the family.', ['service' => $service]) : __('The list and the photograph are sent to an AI service outside this site. Leave out phone numbers, addresses and anything that should stay in the family.') }}</p>
                @if ($problem !== '') <p class="error" role="alert">{{ $problem }}</p> @endif
                <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                    <button class="button" :disabled="sending > 0" wire:loading.attr="disabled" wire:target="read">{{ __('Read the names') }}</button>
                    <span role="status"><span wire:loading wire:target="read">{{ __(':helper is reading the list. This can take a minute or two.', ['helper' => App\Support\Assistant::name()]) }}</span></span>
                </div>
                @if (! $rows) <x-draft :parts="['text']" :kept="$draftFrom" /> @endif
            </form>
        </details>
    @endif

    @if ($rows)
        <form wire:submit="send" class="mt-8" id="names">
            @if ($done !== '') <p class="note mb-6" role="status">{{ $done }}</p> @endif
            <h2>{{ __('The names') }}</h2>
            <p class="mt-2">{{ __('Compare them with your list and correct the spelling. :helper is an AI and can misread a name.', ['helper' => App\Support\Assistant::name()]) }}</p>
            <ul class="mt-4 list-disc space-y-1 ps-6">
                <li>{{ __('Children of :name on this list: :sons sons, :daughters daughters, :unknown not marked. Is that how many there are?', ['name' => $person->displayName(), 'sons' => $sexes['m'], 'daughters' => $sexes['f'], 'unknown' => $sexes['']]) }}</li>
                @foreach ($numbers as $remark) <li class="font-semibold">{{ $remark }}</li> @endforeach
            </ul>
            @php($group = null)
            @foreach ($rows as $key => $row)
                @php($one = $found[$key])
                @php($id = "rows.$key")
                @php($upper = $rows[$row['under']]['name'] ?? $person->displayName())
                @php($before = $group)
                @php($group = $row['as'].'|'.$row['under'].'|'.$row['other'])
                @if ($group !== $before)
                    <h3 class="mt-8 mb-3 text-lg font-semibold" wire:key="group-{{ $key }}">{{ $row['as'] === 'spouse' ? __('Married to :name', ['name' => $upper]) : ($row['other'] !== '' ? __('Children of :name and :other', ['name' => $upper, 'other' => $rows[$row['other']]['name']]) : __('Children of :name', ['name' => $upper])) }}</h3>
                @endif
                <div @class(['mb-3 rounded-2xl border p-4', 'border-clay' => $one['open'], 'border-line' => ! $one['open'], 'bg-page' => ! ($one['linked'] || $one['lost'] || $row['choice'] === 'leave'), 'bg-tint' => $one['linked'] || $one['lost'] || $row['choice'] === 'leave']) wire:key="row-{{ $key }}" role="group" aria-label="{{ $row['name'] }}">
                    <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_9rem_minmax(0,1.1fr)]">
                        <x-input :name="$id.'.name'" :label="$row['number'] !== '' ? __('Name, number :number', ['number' => $row['number']]) : __('Name')" wire:model.live.blur="{{ $id }}.name" dir="auto" autocomplete="off" maxlength="255" />
                        <x-select :name="$id.'.sex'" :label="__('Male or female')" :options="['' => __('Not known'), 'm' => __('Male'), 'f' => __('Female')]" wire:model.live="{{ $id }}.sex" />
                        @if (! $one['lost'])
                            @php($options = ($row['choice'] === '' ? ['' => __('Choose')] : [])
                                + $one['like']->mapWithKeys(fn ($person) => ['is-'.$person->id => __('It is :name, in the record', ['name' => $person->displayName()])])->all()
                                + ['add' => __('Add as a new name'), 'find' => __('Someone else in the record'), 'leave' => __('Leave out')])
                            <x-select :name="$id.'.choice'" :label="__('What to do')" :options="$options" wire:model.live="{{ $id }}.choice" wire:key="choice-{{ $key }}-{{ md5(implode('|', $options)) }}" />
                        @endif
                    </div>
                    @if (! $one['lost'] && $row['choice'] === 'find')
                        <div class="mt-3"><livewire:person-picker wire:model.live="{{ $id }}.person" :label="__('Find them in the record')" :key="'find-'.$key" /></div>
                    @endif
                    <div class="mt-2 space-y-1 text-sm empty:hidden">
                        @if ($one['lost']) <p>{{ __('Not sent, because the parent is left out.') }}</p>
                        @elseif ($one['twice'] !== '') <p class="font-semibold">{{ __('This name is on the list twice in this family: :name. Are they two people?', ['name' => $one['twice']]) }}</p>
                        @elseif ($one['open'] && $one['like']->isNotEmpty()) <p class="font-semibold">{{ __('Someone in this family has a name much like it. Is it the same person?') }}</p> @endif
                        @if ($one['linked']) <p>{{ __('Already in the record here, so nothing is sent.') }}</p> @endif
                        @if ($one['missing']) <p>{{ __('Already in the record. Only the other parent is added.') }}</p> @endif
                        @if ($one['clash'] !== '') <p class="font-semibold">{{ __('The record gives another parent: :name. If the list is right, suggest that correction on their page.', ['name' => $one['clash']]) }}</p> @endif
                        @if ($row['late']) <p>{{ __('The list says that this person is late.') }}</p> @endif
                        @if ($row['unsure'] !== '') <p class="font-semibold">{{ __('Please check:') }} <bdi>{{ $row['unsure'] }}</bdi></p> @endif
                    </div>
                </div>
            @endforeach

            <div class="panel mt-8 space-y-5">
                <x-textarea name="note" :label="__('How do you know? Who told you?')" wire:model="note" maxlength="1000" />
                <p role="status">@if ($open) <strong>{{ __('Names that still need your choice: :count. They are marked.', ['count' => $open]) }}</strong> @else {{ __('Names that go to a custodian: :count.', ['count' => $sending]) }} @endif</p>
                @error('rows') <p class="error" role="alert">{{ $message }}</p> @enderror
                <button class="button" wire:loading.attr="disabled" wire:target="send">{{ __('Send the names to a custodian') }}</button>
                <x-draft :parts="['text', 'rows', 'note']" :kept="$draftFrom" />
            </div>
        </form>
    @endif
@endif
</div>
</div>
