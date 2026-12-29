<div class="mx-auto max-w-4xl px-4 py-10">
    <h1>{{ __('Requests') }}</h1>

    <section class="mt-8">
        <h2>{{ __('People who ask to join') }} ({{ $claims->count() }})</h2>
        @if ($claims->isEmpty()) <p class="mt-2 text-soft">{{ __('No one is waiting.') }}</p> @endif
        <ul class="mt-4 space-y-5">
            @foreach ($claims as $claim)
                <li class="card" wire:key="claim-{{ $claim->id }}">
                    <h3 class="text-lg font-semibold"><bdi>{{ $claim->full_name }}</bdi></h3>
                    <dl class="mt-2 grid gap-x-6 gap-y-1 sm:grid-cols-[12rem_1fr]">
                        <dt class="text-soft">{{ __('Father and mother') }}</dt><dd><bdi>{{ $claim->parents }}</bdi></dd>
                        @if ($claim->grandparents) <dt class="text-soft">{{ __('Grandparents') }}</dt><dd><bdi>{{ $claim->grandparents }}</bdi></dd> @endif
                        @if ($claim->phone) <dt class="text-soft">{{ __('Phone') }}</dt><dd><bdi dir="ltr">{{ $claim->phone }}</bdi></dd> @endif
                        <dt class="text-soft">{{ __('Email') }}</dt><dd class="break-all"><bdi>{{ $claim->user->email }}</bdi> ({{ $claim->user->hasVerifiedEmail() ? __('confirmed') : __('not confirmed yet') }})</dd>
                        @if ($claim->note) <dt class="text-soft">{{ __('Note') }}</dt><dd><bdi>{{ $claim->note }}</bdi></dd> @endif
                    </dl>
                    <div class="mt-4 max-w-lg space-y-4">
                        <livewire:person-picker wire:model="record.{{ $claim->id }}" :label="__('Who is this in the family record?')" :key="'claim-'.$claim->id" />
                        <button class="button" wire:click="admit({{ $claim->id }})">{{ __('Yes, let them in') }}</button>
                        <x-refuse :key="'claim-'.$claim->id" action="refuse({{ $claim->id }})" :label="__('Not this time')" />
                    </div>
                    @error('claim-'.$claim->id) <p class="error" role="alert">{{ $message }}</p> @enderror
                </li>
            @endforeach
        </ul>
    </section>

    <section class="mt-12">
        <h2>{{ __('Corrections') }} ({{ $changes->count() }})</h2>
        @if ($changes->isEmpty()) <p class="mt-2 text-soft">{{ __('No corrections are waiting.') }}</p> @endif
        <ul class="mt-4 space-y-5">
            @foreach ($changes as $change)
                <li class="card" wire:key="change-{{ $change->id }}">
                    <a class="link font-semibold" href="{{ route('people.show', $change->person) }}">{{ $change->person->displayName() }}</a>
                    <x-child-of :person="$change->person" />
                    <p class="mt-2 text-lg">{{ $change->summary() }}</p>
                    @if ($change->note) <p class="mt-1"><bdi>{{ $change->note }}</bdi></p> @endif
                    <p class="mt-1 text-soft">{{ __('From :name', ['name' => $change->user?->name ?? __('someone who has left')]) }}@if ($change->status === 'elder'). {{ __('A custodian passed this to an elder.') }}@endif</p>
                    <div class="mt-4 max-w-lg space-y-4">
                        <div class="flex flex-wrap gap-3">
                            <button class="button" wire:click="approve({{ $change->id }})">{{ $change->kind === 'other' ? __('Done') : __('Change the record') }}</button>
                            @if ($change->status === 'waiting' && ! auth()->user()->overseesAll()) <button class="button-plain" wire:click="passOn({{ $change->id }})">{{ __('Pass to an elder') }}</button> @endif
                        </div>
                        <x-refuse :key="'change-'.$change->id" action="decline({{ $change->id }})" :label="__('Do not change it')" />
                    </div>
                    @error('change-'.$change->id) <p class="error" role="alert">{{ $message }}</p> @enderror
                </li>
            @endforeach
        </ul>
    </section>
</div>
