<div class="mx-auto max-w-page px-4 py-10 md:py-14">
    <h1>{{ __('Who does what') }}</h1>
    <ul class="steps lg:grid-cols-3!">
        <li><h3>{{ __('Custodian') }}</h3>{{ __('Lets relatives of one house in and approves corrections for it.') }}</li>
        <li><h3>{{ __('Elder') }}</h3>{{ __('Decides for every house, and settles what custodians pass on.') }}</li>
        <li><h3>{{ __('Administrator') }}</h3>{{ __('Does all of that, and chooses who does what.') }}</li>
    </ul>
    <div class="mt-10 max-w-xl">
        <label for="search" class="mb-1 block font-semibold">{{ __('Search by name or email') }}</label>
        <input id="search" type="search" class="field" dir="auto" autocomplete="off" wire:model.live.debounce.300ms="search">
    </div>
    <ul class="mt-6 grid items-start gap-5 lg:grid-cols-2">
        @foreach ($users as $user)
            @php($self = $user->is(auth()->user()))
            <li class="card" wire:key="{{ $user->id }}">
                <div class="grid gap-4 sm:grid-cols-[1fr_14rem]">
                    <div class="flex gap-3">
                        <x-face :name="$user->name" />
                        <div class="min-w-0">
                        <p class="text-lg font-semibold"><bdi>{{ $user->name }}</bdi> @if ($self) ({{ __('You') }}) @endif</p>
                        <p class="break-all text-soft"><bdi>{{ $user->email }}</bdi></p>
                        @if ($user->person) <p><a class="link" href="{{ route('people.show', $user->person) }}">{{ $user->person->displayName() }}</a></p> @endif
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
</div>
