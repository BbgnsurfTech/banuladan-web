@php($kinds = [
    'name' => __('The name is written wrongly'), 'other_name' => __('This person has another name'), 'sex' => __('Record as male or female'), 'late' => __('This person is late'),
    'child' => __('A child is missing'), 'parent' => __('A parent is missing'), 'spouse' => __('A husband or wife is missing'), 'unlink' => __('A link is wrong'), 'other' => __('Something else'),
])
@php($adds = $kind === 'parent')
@php($several = in_array($kind, ['child', 'spouse'], true))
<div class="mx-auto max-w-2xl px-4 py-10 md:py-14">
    <p class="app:hidden"><a class="link" href="{{ route('people.show', $person) }}">{{ __('Back to :name', ['name' => $person->displayName()]) }}</a></p>
    <h1 class="mt-4">{{ __('Suggest a correction') }}</h1>
    <p class="mt-3">{{ __('A custodian of this house reads it first. Nothing changes until they agree.') }}</p>
    @if ($sent) <p class="note mt-4" role="status">{{ __('Thank you. Your suggestion was sent. You can follow it on your page.') }}</p> @endif
    @if ($kind === 'child' && App\Support\Answerer::open()) <p class="mt-3">{{ __('Do you have a whole list, on paper or in a message?') }} <a class="link" href="{{ route('people.list', $person) }}">{{ __('Let :helper read it', ['helper' => App\Support\Assistant::name()]) }}</a></p> @endif
    <x-draft-note :from="$draftFrom" class="mt-4" />
    <form wire:submit="send" class="panel mt-6 space-y-5">
        <div>
            <label for="kind" class="mb-1 block font-semibold">{{ __('What should change?') }}</label>
            <select id="kind" class="field" wire:model.live="kind">
                @foreach ($kinds as $value => $text) <option value="{{ $value }}">{{ $text }}</option> @endforeach
            </select>
        </div>
        @if ($kind === 'parent')
            <div>
                <label for="role" class="mb-1 block font-semibold">{{ __('Which parent?') }}</label>
                <select id="role" class="field" wire:model="role"><option value="mother">{{ __('Mother') }}</option><option value="father">{{ __('Father') }}</option></select>
            </div>
        @endif
        @if ($adds)
            <livewire:person-picker wire:model.live="other" :label="__('Look for them in the record first')" :key="'other-'.$kind" />
        @endif
        @if (in_array($kind, ['name', 'other_name'], true) || ($adds && ! $other))
            <x-input name="name" :label="$adds ? __('If they are not in the record, write the name') : __('Correct name')" wire:model="name" dir="auto" autocomplete="off" />
        @endif
        @if ($several)
            <ol class="space-y-4">
                @foreach ($people as $line => $one)
                    <li class="rounded-lg bg-tint p-4" wire:key="{{ $line }}" @if ($loop->last && ! $loop->first) x-data x-init="$el.querySelector('input')?.focus()" @endif>
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="text-base font-semibold">{{ $kind === 'child' ? __('Child :number', ['number' => $loop->iteration]) : __('Husband or wife :number', ['number' => $loop->iteration]) }}</h2>
                            @if (count($people) > 1) <button type="button" class="link min-h-11 cursor-pointer" x-on:click="([...$el.closest('li').querySelectorAll('input')].every((box) => ! box.value) || confirm(@js(__('Remove this one? What you wrote in it is lost.')))) && $wire.removeLine(@js($line))" aria-label="{{ __('Remove number :number', ['number' => $loop->iteration]) }}">{{ __('Remove') }}</button> @endif
                        </div>
                        @if ($one['known'])
                            <livewire:person-picker wire:model="people.{{ $line }}.other" :label="__('Find them in the record')" :key="'known-'.$line" />
                            @error("people.$line.other") <p class="error" role="alert">{{ $message }}</p> @enderror
                        @else
                            <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_11rem]">
                                <x-input name="people.{{ $line }}.name" :label="__('Name')" wire:model="people.{{ $line }}.name" dir="auto" autocomplete="off" />
                                <x-select name="people.{{ $line }}.sex" :label="__('Male or female')" :options="['' => __('Not known'), 'm' => __('Male'), 'f' => __('Female')]" wire:model="people.{{ $line }}.sex" />
                            </div>
                        @endif
                        <button type="button" class="link mt-2 min-h-11 cursor-pointer text-start" wire:click="switchLine('{{ $line }}')">{{ $one['known'] ? __('Not in the record? Write the name') : __('Already in the record? Find them there') }}</button>
                    </li>
                @endforeach
            </ol>
            @if (count($people) < App\Livewire\SuggestChange::LINES)
                <button type="button" class="button-plain w-full" wire:click="addLine"><span aria-hidden="true" class="me-2 text-xl leading-none">+</span>{{ $kind === 'child' ? __('Add another child') : __('Add another husband or wife') }}</button>
            @endif
        @endif
        @if ($kind === 'sex')
            <div>
                <label for="sex" class="mb-1 block font-semibold">{{ __('Male or female') }}</label>
                <select id="sex" class="field" wire:model="sex"><option value="">{{ __('Not known') }}</option><option value="m">{{ __('Male') }}</option><option value="f">{{ __('Female') }}</option></select>
                @error('sex') <p class="error">{{ $message }}</p> @enderror
            </div>
        @endif
        @if ($kind === 'unlink')
            <div>
                <label for="wrong" class="mb-1 block font-semibold">{{ __('Who is linked wrongly?') }}</label>
                <select id="wrong" class="field" wire:model="wrong">
                    <option value="">{{ __('Choose a name') }}</option>
                    @foreach ($relatives as $relative) <option value="{{ $relative->id }}">{{ $relative->displayName() }}</option> @endforeach
                </select>
                @error('wrong') <p class="error">{{ $message }}</p> @enderror
            </div>
        @endif
        <x-textarea name="note" :label="__('How do you know? Who told you?')" wire:model="note" />
        <button class="button">{{ __('Send the suggestion') }}</button>
        <x-draft :parts="['kind', 'name', 'sex', 'role', 'other', 'people', 'wrong', 'note']" :kept="$draftFrom" />
    </form>
</div>
