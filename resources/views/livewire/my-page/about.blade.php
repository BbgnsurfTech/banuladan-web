@php($parts = [
    'phone' => [__('Phone'), 'tel'], 'email' => [__('Email that relatives can use'), 'email'], 'town' => [__('Town'), 'text'],
    'address' => [__('Address'), 'text'], 'birth_date' => [__('Date of birth'), 'date'],
])
<form wire:submit="save" class="panel space-y-5">
    <x-draft-note :from="$draftFrom" />
    <p class="text-soft">{{ __('All of this is optional. Only you see it until you choose someone else.') }} {{ __('Close family means parents, grandparents, children, grandchildren, brothers and sisters, husband or wife, aunts and uncles, nieces and nephews, and first cousins.') }}</p>
    @foreach ($parts as $part => [$label, $type])
        <div class="grid gap-x-4 gap-y-2 sm:grid-cols-[1fr_12rem]">
            @if ($type === 'tel') <x-phone name="profile.phone" key="phone" :label="$label" autocomplete="off" />
            @else <x-input name="profile.{{ $part }}" :type="$type" :label="$label" wire:model="profile.{{ $part }}" :dir="$type === 'text' ? 'auto' : 'ltr'" autocomplete="off" /> @endif
            <x-audience :part="$part" :label="$label" />
        </div>
    @endforeach
    <div class="grid gap-x-4 gap-y-2 sm:grid-cols-[1fr_12rem]">
        <x-textarea name="profile.about" :label="__('A few words about me')" wire:model="profile.about" />
        <x-audience part="about" :label="__('A few words about me')" />
    </div>
    @if ($person)
        <label class="flex min-h-11 items-center gap-3"><input type="checkbox" wire:model="hidden" class="size-5 shrink-0"> {{ __('Hide my name from other members. The custodians of my house, elders and administrators still see it.') }}</label>
    @endif
    <div class="flex flex-wrap items-center gap-4">
        <button class="button">{{ __('Save') }}</button>
        <x-draft :parts="['profile', 'visible', 'country', 'hidden']" :kept="$draftFrom" />
    </div>
</form>
