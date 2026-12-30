<div class="mx-auto max-w-page px-4 py-10 md:py-14">
    <h1>{{ __('Requests') }}</h1>
    <p class="mt-2"><a class="link inline-flex min-h-11 items-center" href="{{ route('how-to') }}#let-in">{{ __('Read how to do this') }}</a></p>

    <section class="mt-8">
        <h2>{{ __('People who ask to join') }} ({{ $waiting }})</h2>
        @if (! $waiting) <p class="note mt-3 max-w-xl">{{ __('No one is waiting.') }}</p>
        @else
            <div class="mt-4 inline-flex max-w-full flex-wrap rounded-lg border border-soft p-0.5" role="group" aria-label="{{ __('Filter by email') }}">
                @foreach ($emails as $value => [$text, $number])
                    <button type="button" wire:click="$set('email', '{{ $value }}')" aria-pressed="{{ $email === $value ? 'true' : 'false' }}" class="min-h-10 cursor-pointer rounded-md px-4 font-semibold text-link hover:bg-tint aria-pressed:bg-teal aria-pressed:text-white">{{ $text }} ({{ $number }})</button>
                @endforeach
            </div>
            <p class="mt-2 text-soft">{{ __('You can let someone in once they have confirmed their email.') }}</p>
            @if ($claims->isEmpty()) <p class="note mt-4 max-w-xl" role="status">{{ __('No request fits this.') }}</p> @endif
        @endif
        <ul class="mt-4 space-y-5">
            @foreach ($claims as $claim)
                <li id="claim-{{ $claim->id }}" class="panel grid gap-x-10 gap-y-5 target:border-hot lg:grid-cols-2" wire:key="claim-{{ $claim->id }}">
                    <div>
                    <h3 class="flex items-center gap-3 text-xl font-semibold"><x-face :name="$claim->full_name" /> <bdi>{{ $claim->full_name }}</bdi></h3>
                    <dl class="facts mt-4">
                        <dt class="text-soft">{{ __('Father and mother') }}</dt><dd><bdi>{{ $claim->parents }}</bdi></dd>
                        @if ($claim->grandparents) <dt class="text-soft">{{ __('Grandparents') }}</dt><dd><bdi>{{ $claim->grandparents }}</bdi></dd> @endif
                        @if ($claim->phone) <dt class="text-soft">{{ __('Phone') }}</dt><dd><x-phone-link :number="$claim->phone" /></dd> @endif
                        <dt class="text-soft">{{ __('Email') }}</dt><dd class="break-all"><bdi>{{ $claim->user->email }}</bdi> ({{ $claim->user->hasVerifiedEmail() ? __('confirmed') : __('not confirmed yet') }})</dd>
                        @if ($claim->note) <dt class="text-soft">{{ __('Note') }}</dt><dd><bdi>{{ $claim->note }}</bdi></dd> @endif
                    </dl>
                    </div>
                    <div class="space-y-5">
                        <livewire:person-picker wire:model="record.{{ $claim->id }}" :label="__('Who is this in the family record?')" :key="'claim-'.$claim->id" />
                        <button class="button" wire:click="admit({{ $claim->id }})">{{ __('Yes, let them in') }}</button>
                        <x-refuse :key="'claim-'.$claim->id" action="refuse({{ $claim->id }})" :label="__('Not this time')" />
                    </div>
                    @error('claim-'.$claim->id) <p class="error lg:col-span-2" role="alert">{{ $message }}</p> @enderror
                </li>
            @endforeach
        </ul>
    </section>

    <section class="mt-12">
        <h2>{{ __('Corrections') }} ({{ $changes->count() }})</h2>
        @if ($changes->isEmpty()) <p class="note mt-3 max-w-xl">{{ __('No corrections are waiting.') }}</p> @endif
        <ul class="mt-4 space-y-5">
            @foreach ($changes as $change)
                <li class="panel grid gap-x-10 gap-y-5 lg:grid-cols-2" wire:key="change-{{ $change->id }}">
                    <div>
                    <a class="link text-lg font-semibold" href="{{ route('people.show', $change->person) }}">{{ $change->person->displayName() }}</a>
                    <x-child-of :person="$change->person" />
                    <p class="mt-2 text-lg">{{ $change->summary() }}</p>
                    @if ($change->note) <p class="mt-1"><bdi>{{ $change->note }}</bdi></p> @endif
                    <p class="mt-1 text-soft">{{ __('From :name', ['name' => $change->user?->name ?? __('someone who has left')]) }}@if ($change->status === 'elder'). {{ __('A custodian passed this to an elder.') }}@endif</p>
                    </div>
                    <div class="space-y-5">
                        <div class="flex flex-wrap gap-3">
                            <button class="button" wire:click="approve({{ $change->id }})">{{ $change->kind === 'other' ? __('Done') : __('Change the record') }}</button>
                            @if ($change->status === 'waiting' && ! auth()->user()->overseesAll()) <button class="button-plain" wire:click="passOn({{ $change->id }})">{{ __('Pass to an elder') }}</button> @endif
                        </div>
                        <x-refuse :key="'change-'.$change->id" action="decline({{ $change->id }})" :label="__('Do not change it')" />
                    </div>
                    @error('change-'.$change->id) <p class="error lg:col-span-2" role="alert">{{ $message }}</p> @enderror
                </li>
            @endforeach
        </ul>
    </section>
</div>
