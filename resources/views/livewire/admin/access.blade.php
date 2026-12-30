<x-admin :title="__('Access and custodians')" :intro="__('Choose who may let relatives in, approve corrections and look after the site.')" :$done>
    <ul class="steps mt-0! sm:grid-cols-3!">
        <li><h3>{{ __('Custodian') }}</h3>{{ __('Lets relatives of one house in and approves corrections for it.') }}</li>
        <li><h3>{{ __('Elder') }}</h3>{{ __('Decides for every house, and settles what custodians pass on.') }}</li>
        <li><h3>{{ __('Administrator') }}</h3>{{ __('Does all of that, and chooses who does what.') }}</li>
    </ul>
    <section class="panel mt-8">
        <h2>{{ __('Invite a custodian or a member') }}</h2>
        <p class="mt-1 text-soft">{{ __('Choose someone in the record. They get a link that opens their account, and their task starts at once.') }}</p>
        @if ($link) <x-invitation class="mt-4" :$messages :$emailed /> @endif
        <form wire:submit="invite" class="mt-5 grid items-start gap-5 md:grid-cols-2">
            <div>
                <livewire:person-picker wire:model.live="guest" :label="__('Who do you invite?')" key="guest" />
                @error('guest') <p class="error" role="alert">{{ $message }}</p> @enderror
            </div>
            <x-input name="email" type="email" :label="__('Their email, if you have it')" wire:model="email" />
            <div>
                <label for="task" class="mb-1 block font-semibold">{{ __('Task') }}</label>
                <select id="task" class="field" wire:model.live="task">
                    <option value="custodian">{{ __('Custodian') }}</option><option value="elder">{{ __('Elder') }}</option><option value="member">{{ __('Member') }}</option>
                </select>
            </div>
            @if ($task === 'custodian')
                <div wire:key="house">
                    <livewire:person-picker wire:model.live="house" :label="__('Head of the house they look after')" key="house-picker" />
                    @error('house') <p class="error" role="alert">{{ $message }}</p> @enderror
                </div>
            @endif
            <div class="md:col-span-2"><button class="button">{{ __('Make the invitation') }}</button></div>
        </form>
        @if ($invitations->isNotEmpty())
            <h3 class="mt-8 font-semibold">{{ __('Invitations not used yet') }}</h3>
            <ul class="mt-2 divide-y divide-line">
                @foreach ($invitations as $invitation)
                    <li class="flex flex-wrap items-center gap-x-4 py-2" wire:key="invitation-{{ $invitation->id }}">
                        <span class="min-w-0 flex-1 wrap-anywhere"><span class="font-semibold">{{ $invitation->person->displayName() }}</span>
                            <span class="block text-sm text-soft">{{ $roles[$invitation->role->value] }}@if ($invitation->head): {{ __('house of :name', ['name' => $invitation->head->displayName()]) }}@endif @if ($invitation->email)<bdi>({{ $invitation->email }})</bdi>@endif</span></span>
                        <button class="link min-h-11 cursor-pointer" wire:click="cancelInvitation({{ $invitation->id }})">{{ __('Cancel') }}</button>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
    <h2 class="mt-12">{{ __('People with an account') }}</h2>
    @if ($waiting)
        <p class="note mt-4 flex flex-wrap items-center gap-x-5"><strong>{{ __('Waiting to be let in: :count', ['count' => number_format($waiting)]) }}</strong>
            <button class="link min-h-11 cursor-pointer" wire:click="showWaiting">{{ __('Show them') }}</button>
            <a class="link inline-flex min-h-11 items-center" href="{{ route('requests') }}">{{ __('Open Requests') }}</a></p>
    @endif
    <div class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-[minmax(0,2fr)_minmax(0,1.3fr)_minmax(0,1fr)]">
        <div class="sm:col-span-2 xl:col-span-1">
            <label for="search" class="mb-1 block font-semibold">{{ __('Search by name or email') }}</label>
            <input id="search" type="search" class="field" dir="auto" autocomplete="off" wire:model.live.debounce.300ms="search">
        </div>
        <x-select name="show" :label="__('Show')" wire:model.live="show" :options="['' => __('All accounts'), 'waiting' => __('Waiting to be let in'), 'members' => __('With access'), 'nameless' => __('With access, no name in the record'), 'off' => __('Without access')]" />
        <x-select name="duty" :label="__('Task')" wire:model.live="duty" :options="['' => __('All')] + $roles" />
    </div>
    <div class="mt-5 flex flex-wrap items-center justify-between gap-x-6 gap-y-3">
        <p class="text-soft" role="status">{{ __('Accounts: :count', ['count' => number_format($users->total())]) }}</p>
        <div class="flex rounded-lg border border-soft p-0.5" role="group" aria-label="{{ __('View') }}">
            @foreach (['cards' => __('Cards'), 'table' => __('Table')] as $value => $text)
                <button type="button" wire:click="$set('look', '{{ $value }}')" aria-pressed="{{ $look === $value ? 'true' : 'false' }}" class="min-h-10 cursor-pointer rounded-md px-4 font-semibold text-link hover:bg-tint aria-pressed:bg-teal aria-pressed:text-white">{{ $text }}</button>
            @endforeach
        </div>
    </div>
    @if ($users->isEmpty()) <p class="note mt-4">{{ __('No account fits this.') }}</p>
    @elseif ($look === 'table') @include('livewire.admin.access.table')
    @else @include('livewire.admin.access.cards') @endif
    <div class="mt-8 flex flex-wrap items-end justify-between gap-5">
        <x-pages :items="$users" />
        @if ($users->total() > 10) <div class="w-44"><x-select name="many" :label="__('Accounts on a page')" wire:model.live="many" :options="$sizes" /></div> @endif
    </div>
</x-admin>
