@php($kinds = [
    'name' => __('The name is written wrongly'), 'other_name' => __('This person has another name'), 'sex' => __('Record as male or female'), 'late' => __('This person is late'),
    'child' => __('A child is missing'), 'parent' => __('A parent is missing'), 'spouse' => __('A husband or wife is missing'), 'unlink' => __('A link is wrong'), 'other' => __('Something else'),
])
@php($adds = in_array($kind, ['child', 'parent', 'spouse'], true))
<div class="mx-auto max-w-2xl px-4 py-10 md:py-14">
    <p><a class="link" href="{{ route('people.show', $person) }}">{{ __('Back to :name', ['name' => $person->displayName()]) }}</a></p>
    <h1 class="mt-4">{{ __('Suggest a correction') }}</h1>
    <p class="mt-3">{{ __('A custodian of this house reads it first. Nothing changes until they agree.') }}</p>
    @if ($sent) <p class="note mt-4" role="status">{{ __('Thank you. Your suggestion was sent. You can follow it on your page.') }}</p> @endif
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
        @if ($kind === 'sex' || (in_array($kind, ['child', 'spouse'], true) && ! $other))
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
    </form>
</div>
