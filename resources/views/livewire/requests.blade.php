<div class="mx-auto max-w-page px-4 py-10 md:py-14">
    <h1>{{ __('Requests') }}</h1>
    <p class="mt-2"><a class="link inline-flex min-h-11 items-center" href="{{ route('how-to') }}#let-in">{{ __('Read how to do this') }}</a></p>
    @unless (auth()->user()->hasEnabledTwoFactorAuthentication()) <p class="note mt-3 max-w-2xl">{{ __('Your account can change the family record. Protect it with a code from your phone, besides your password.') }} <a class="link inline-flex min-h-11 items-center" href="{{ route('two-step') }}">{{ __('Switch on two-step sign-in') }}</a></p> @endunless

    @if ($fathers) <p class="mt-3">{{ __('Children whose father is not recorded: :count.', ['count' => number_format($fathers)]) }} <a class="link inline-flex min-h-11 items-center" href="{{ route('fathers') }}">{{ __('Fill in the fathers') }}</a></p> @endif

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
            @if ($ask)
                <div class="note mt-4 flex max-w-2xl flex-wrap items-center gap-4">
                    <p class="min-w-56 flex-1">{{ __('Some people were waiting before they could choose their own name: :count. Write to them, so that they know.', ['count' => $ask]) }}</p>
                    <button class="button-plain" wire:click="askToChoose">{{ __('Send them an email') }}</button>
                </div>
            @endif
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
                        @if ($claim->person)
                            <div class="rounded-lg bg-tint p-4">
                                <p class="font-semibold">{{ $claim->missing ? __('They are not in the record yet. This is where they say they belong:') : __('They say that this is them:') }}</p>
                                <x-chosen :$claim />
                                @if ($claim->missing && $claim->person->children->isNotEmpty())
                                    <p class="mt-3 text-soft">{{ __('Children of :name in the record:', ['name' => $claim->person->displayName()]) }} {{ $claim->person->children->map->displayName()->implode(app()->getLocale() === 'ha-Arab' ? '، ' : ', ') }}</p>
                                @endif
                                <button class="button mt-4" wire:click="admitChosen({{ $claim->id }}, '{{ $claim->choice() }}')">{{ $claim->missing ? __('Yes, add them and let them in') : __('Yes, let them in') }}</button>
                            </div>
                        @endif
                        <details @if (! $claim->person) open @endif wire:key="other-{{ $claim->id }}-{{ (int) (bool) $claim->person }}" wire:ignore.self>
                            <summary @class(['link min-h-11 cursor-pointer py-2', 'hidden' => ! $claim->person])>{{ __('This is someone else in the record') }}</summary>
                            <div class="space-y-5">
                                <livewire:person-picker wire:model="record.{{ $claim->id }}" :label="__('Who is this in the family record?')" :key="'claim-'.$claim->id" />
                                <button class="{{ $claim->person ? 'button-plain' : 'button' }}" wire:click="admit({{ $claim->id }})">{{ __('Yes, let them in') }}</button>
                            </div>
                        </details>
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
                    @php($added = $change->added())
                    @if (App\Livewire\Requests::several($change))
                        <fieldset class="mt-3">
                            <legend class="text-lg">{{ $change->kind === 'list' ? __('Add these names from a family list (:count)', ['count' => count($added)]) : ($change->kind === 'child' ? __('Add these children (:count)', ['count' => count($added)]) : __('Add these husbands or wives (:count)', ['count' => count($added)])) }}</legend>
                            <p class="text-soft">{{ __('Take the mark away from a name that should not be added.') }}</p>
                            @foreach ($added as $at => $one)
                                <label class="mt-1 flex min-h-11 cursor-pointer items-center gap-3">
                                    <input type="checkbox" class="size-5 flex-none accent-teal" value="{{ $at }}" wire:model="take.{{ $change->id }}">
                                    <span><bdi class="font-semibold">{{ $change::nameOf($one) }}</bdi>
                                        @if (isset($one['person_id'])) <span class="text-soft">({{ __('already in the record') }})</span> @elseif (isset($one['sex'])) <span class="text-soft">({{ $one['sex'] === 'f' ? __('Female') : __('Male') }})</span> @endif
                                        @if ($one['late'] ?? false) <span class="text-soft">({{ __('Late') }})</span> @endif
                                        @if ($change->kind === 'list') <span class="block text-sm text-soft">{{ $change->place($one) }}</span> @endif
                                        @if ($alike = $change->alike($one)) <span class="block text-sm">{{ __('Much like a child already recorded: :names', ['names' => $alike]) }}</span> @endif</span>
                                </label>
                            @endforeach
                        </fieldset>
                    @else
                        <p class="mt-2 text-lg">{{ $change->summary() }}</p>
                        @if ($added && $alike = $change->alike($added[0])) <p class="text-sm">{{ __('Much like a child already recorded: :names', ['names' => $alike]) }}</p> @endif
                    @endif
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

    @if ($privacy->isNotEmpty())
    <section id="privacy" class="mt-12 scroll-mt-24">
        <h2>{{ __('Privacy') }} ({{ $privacy->count() }})</h2>
        <p class="mt-2 max-w-2xl text-soft">{{ __('Relatives who ask to hide, remove or correct something. A person has the right to an answer, so please do not let it wait.') }}</p>
        <ul class="mt-4 space-y-5">
            @foreach ($privacy as $one)
                <li class="panel grid gap-x-10 gap-y-5 lg:grid-cols-2" wire:key="privacy-{{ $one->id }}">
                    <div>
                        <h3 class="text-xl font-semibold">{{ $wishes[$one->wish] }}</h3>
                        <dl class="facts mt-4">
                            <dt class="text-soft">{{ __('About') }}</dt>
                            <dd>@if ($one->person) <a class="link" href="{{ route('people.show', $one->person) }}">{{ $one->person->displayName() }}</a> <x-child-of :person="$one->person" /> @if ($one->person->name_hidden) <span class="block text-soft">{{ __('This name is hidden now.') }}</span> @endif @endif
                                @if ($one->about) <bdi class="block">{{ $one->about }}</bdi> @endif</dd>
                            <dt class="text-soft">{{ __('Asked by') }}</dt><dd><bdi>{{ $one->name }}</bdi> <span class="block break-all"><bdi>{{ $one->email }}</bdi></span> @unless ($one->user) <span class="block text-soft">{{ __('Without an account. Make sure who they are before you tell them anything about someone.') }}</span> @endunless</dd>
                            <dt class="text-soft">{{ __('Answer before') }}</dt><dd>{{ $one->created_at->addDays(config('family.privacy_days'))->timezone(config('family.timezone'))->format('d/m/Y') }}</dd>
                            @if ($one->note) <dt class="text-soft">{{ __('Note') }}</dt><dd class="whitespace-pre-line"><bdi>{{ $one->note }}</bdi></dd> @endif
                        </dl>
                    </div>
                    <div class="space-y-5">
                        @if (! $one->person)
                            <livewire:person-picker wire:model="who.{{ $one->id }}" :label="__('Who is this in the family record?')" :key="'privacy-'.$one->id" />
                            <button class="button-plain" wire:click="about({{ $one->id }})">{{ __('It is about this person') }}</button>
                        @elseif (! $one->person->name_hidden)
                            <button class="button-plain" wire:click="hide({{ $one->id }})">{{ __('Hide this name from members') }}</button>
                        @endif
                        <form wire:submit="settle({{ $one->id }})" class="space-y-3">
                            <x-textarea :name="'answer.privacy-'.$one->id" :label="__('Your answer. They get it by email.')" wire:model="answer.privacy-{{ $one->id }}" />
                            <button class="button">{{ __('Send the answer') }}</button>
                        </form>
                    </div>
                    @error('privacy-'.$one->id) <p class="error lg:col-span-2" role="alert">{{ $message }}</p> @enderror
                </li>
            @endforeach
        </ul>
    </section>
    @endif
</div>
