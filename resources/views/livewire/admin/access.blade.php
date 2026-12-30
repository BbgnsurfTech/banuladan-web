<x-admin :title="__('Access and custodians')" :intro="__('Choose who may let relatives in, approve corrections and look after the site.')">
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
    <div class="mt-4 max-w-xl">
        <label for="search" class="mb-1 block font-semibold">{{ __('Search by name or email') }}</label>
        <input id="search" type="search" class="field" dir="auto" autocomplete="off" wire:model.live.debounce.300ms="search">
    </div>
    <ul class="mt-6 grid items-start gap-5">
        @foreach ($users as $user)
            @php($self = $user->is(auth()->user()))
            <li class="card" wire:key="{{ $user->id }}">
                <div class="grid gap-4 sm:grid-cols-[1fr_14rem]">
                    <div class="flex gap-3">
                        <x-face :name="$user->name" />
                        <div class="min-w-0">
                        <p class="text-lg font-semibold"><bdi>{{ $user->name }}</bdi> @if ($self) ({{ __('You') }}) @endif</p>
                        <p class="break-all text-soft"><bdi>{{ $user->email }}</bdi></p>
                        @if ($user->person) <p><a class="link" href="{{ route('people.show', $user->person) }}">{{ $user->person->displayName() }}</a></p>
                        @else <p class="text-soft">{{ __('Not joined to a name in the record') }}</p> @endif
                        @if ($user->isMember() && $joining !== $user->id) <p><button class="link min-h-11 cursor-pointer" wire:click="startJoining({{ $user->id }})">{{ $user->person ? __('Change the name') : __('Join to a name') }}</button></p> @endif
                        </div>
                    </div>
                    @unless ($self)
                        <div>
                            <label for="role-{{ $user->id }}" class="mb-1 block text-soft">{{ __('Task') }}</label>
                            <select id="role-{{ $user->id }}" class="field" wire:change="setRole({{ $user->id }}, $event.target.value)">
                                @foreach ($roles as $value => $text) <option value="{{ $value }}" @selected($user->role->value === $value)>{{ $text }}</option> @endforeach
                            </select>
                        </div>
                    @endunless
                </div>
                @if ($joining === $user->id && $user->isMember())
                    <form wire:submit="joinName" class="mt-4 max-w-md space-y-3 border-t border-line pt-4" wire:key="join-{{ $user->id }}">
                        <livewire:person-picker wire:model="name" :label="__('Who is this in the family record?')" :key="'name-'.$user->id" />
                        @error('name') <p class="error" role="alert">{{ $message }}</p> @enderror
                        <div class="flex flex-wrap items-center gap-4">
                            <button class="button">{{ __('Join to this name') }}</button>
                            <button type="button" class="link min-h-11 cursor-pointer" wire:click="startJoining(null)">{{ __('Cancel') }}</button>
                            @if ($user->person) <button type="button" class="link min-h-11 cursor-pointer" wire:click="removeName({{ $user->id }})" wire:confirm="{{ __('Take this name off the account?') }}">{{ __('Take the name off') }}</button> @endif
                        </div>
                    </form>
                @endif
                @if ($user->role === App\Enums\Role::Custodian)
                    <div class="mt-4 border-t border-line pt-4">
                        <p class="font-semibold">{{ __('Looks after the house of') }}</p>
                        <ul class="mt-1">
                            @foreach ($user->custodianOf as $house)
                                <li class="flex items-center gap-3" wire:key="house-{{ $house->id }}">{{ $house->head->displayName() }} <button class="link min-h-11 cursor-pointer" wire:click="removeHouse({{ $house->id }})" aria-label="{{ __('Remove :name', ['name' => $house->head->displayName()]) }}">{{ __('Remove') }}</button></li>
                            @endforeach
                        </ul>
                        <div class="mt-3 max-w-md space-y-3">
                            <livewire:person-picker wire:model="head.{{ $user->id }}" :label="__('Add a house: who is its head?')" :key="'head-'.$user->id.'-'.$user->custodianOf->count()" />
                            <button class="button-plain" wire:click="addHouse({{ $user->id }})">{{ __('Add this house') }}</button>
                        </div>
                    </div>
                @endif
                @unless ($self)
                    <p class="mt-3"><button class="link min-h-11 cursor-pointer" wire:click="setAccess({{ $user->id }}, {{ $user->isMember() ? 'false' : 'true' }})">{{ $user->isMember() ? __('Switch off their access') : __('Switch on their access') }}</button></p>
                @endunless
            </li>
        @endforeach
    </ul>
    @if ($users->hasPages())
        <div class="mt-8 flex items-center gap-4">
            @if (! $users->onFirstPage()) <button class="button-plain" wire:click="previousPage">{{ __('Previous') }}</button> @endif
            @if ($users->hasMorePages()) <button class="button-plain" wire:click="nextPage">{{ __('Next') }}</button> @endif
        </div>
    @endif
</x-admin>
