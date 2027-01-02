{{-- Below the md size every row becomes a block, so nothing has to be moved sideways. --}}
<table class="mt-4 w-full max-md:block">
    <thead class="max-md:sr-only">
        <tr class="border-b-2 border-clay text-start">
            @foreach (['name' => __('Account'), '' => __('Name in the record'), 'role' => __('Task'), 'approved_at' => __('Access since')] as $column => $text)
                <th scope="col" class="py-1 pe-4 text-start font-semibold" @if ($column && $sort === $column) aria-sort="{{ $down ? 'descending' : 'ascending' }}" @endif>
                    @if ($column) <button type="button" class="flex min-h-11 cursor-pointer items-center gap-1 text-start text-link hover:underline" wire:click="sortBy('{{ $column }}')">{{ $text }} <span aria-hidden="true">{{ $sort === $column ? ($down ? '↓' : '↑') : '↕' }}</span></button>
                    @else {{ $text }} @endif
                </th>
            @endforeach
        </tr>
    </thead>
    @foreach ($users as $user)
        @php($self = $user->is(auth()->user()))
        <tbody class="border-b border-line max-md:block max-md:py-3" wire:key="{{ $user->id }}">
            <tr class="align-top max-md:block *:py-3 *:pe-4 *:max-md:block *:max-md:py-1 *:max-md:pe-0">
                <th scope="row" class="text-start font-normal wrap-anywhere md:w-[34%]">
                    <span class="font-semibold"><bdi>{{ $user->name }}</bdi> @if ($self) ({{ __('You') }}) @endif</span>
                    <span class="block text-sm text-soft"><bdi>{{ $user->email }}</bdi></span>
                    <button class="link min-h-11 cursor-pointer text-sm" wire:click="edit({{ $user->id }}, 'name')">{{ __('Correct the spelling') }}</button>
                </th>
                <td class="wrap-anywhere">
                    <span class="text-sm text-soft md:hidden">{{ __('Name in the record') }}:</span>
                    @if ($user->person) <a class="link" href="{{ route('people.show', $user->person) }}">{{ $user->person->displayName() }}</a>
                    @else <span class="text-soft">{{ __('None yet') }}</span> @endif
                    @if ($user->isMember() || $user->waits()) <button class="link block min-h-11 cursor-pointer text-start text-sm" wire:click="startJoining({{ $user->id }})">{{ $user->person ? __('Change the name') : __('Join to a name') }}</button> @endif
                </td>
                <td>
                    <span class="text-sm text-soft md:hidden">{{ __('Task') }}:</span>
                    @if ($self) {{ $roles[$user->role->value] }}
                    @elseif ($user->waits()) <span class="text-soft">{{ __('None yet') }}</span>
                    @else
                        <select aria-label="{{ __('Task of :name', ['name' => $user->name]) }}" class="field max-md:max-w-60" wire:change="setRole({{ $user->id }}, $event.target.value)">
                            @foreach ($roles as $value => $text) <option value="{{ $value }}" @selected($user->role->value === $value)>{{ $text }}</option> @endforeach
                        </select>
                    @endif
                    @if ($user->role === App\Enums\Role::Custodian)
                        <span class="mt-1 block text-sm text-soft">{{ $user->custodianOf->map(fn ($house) => $house->head->displayName())->implode(', ') ?: __('No house yet') }}</span>
                        <button class="link min-h-11 cursor-pointer text-start text-sm" wire:click="edit({{ $user->id }}, 'houses')">{{ __('Change the houses') }}</button>
                    @endif
                </td>
                <td class="md:pe-0!">
                    @if ($user->waits())
                        <span class="font-semibold">{{ __('Waiting to be let in') }}</span>
                        <a class="link flex min-h-11 items-center text-sm" href="{{ route('requests', ['all' => 1]) }}#claim-{{ $user->claim->id }}">{{ __('Open their request') }}</a>
                    @else
                        @if ($user->isMember()) <span class="md:hidden">{{ __('Access since') }}</span> <bdi>{{ $user->approved_at->locale('en')->timezone(config('family.timezone'))->format('j M Y') }}</bdi> @else <span class="text-soft">{{ __('No access') }}</span> @endif
                        @unless ($self) <button class="link block min-h-11 cursor-pointer text-start text-sm" wire:click="setAccess({{ $user->id }}, {{ $user->isMember() ? 'false' : 'true' }})">{{ $user->isMember() ? __('Switch off their access') : __('Switch on their access') }}</button> @endunless
                        @if ($user->hasEnabledTwoFactorAuthentication() && ! $self) <button class="link block min-h-11 cursor-pointer text-start text-sm" wire:click="stopTwoStep({{ $user->id }})" wire:confirm="{{ __('Switch off two-step sign-in for :name? Do this only when they asked you themselves, for example by phone.', ['name' => $user->name]) }}">{{ __('Switch off their two-step sign-in') }}</button> @endif
                    @endif
                </td>
            </tr>
            @if ($joining === $user->id || $editing === $user->id)
                <tr class="max-md:block" wire:key="open-{{ $user->id }}-{{ $joining ? 'join' : $part }}">
                    <td colspan="4" class="pb-5 max-md:block">
                        <div class="rounded-2xl bg-tint p-4 sm:p-5">
                            @if ($joining === $user->id) @include('livewire.admin.access.join')
                            @elseif ($part === 'houses')
                                @include('livewire.admin.access.houses')
                                <button type="button" class="link mt-3 min-h-11 cursor-pointer" wire:click="startJoining(null)">{{ __('Close') }}</button>
                            @else
                                <form wire:submit="rename" class="max-w-md space-y-3">
                                    <x-input name="called" :label="__('Name of this account')" wire:model="called" dir="auto" maxlength="255" />
                                    <div class="flex flex-wrap items-center gap-4"><button class="button">{{ __('Save') }}</button>
                                        <button type="button" class="link min-h-11 cursor-pointer" wire:click="startJoining(null)">{{ __('Cancel') }}</button></div>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endif
        </tbody>
    @endforeach
</table>
