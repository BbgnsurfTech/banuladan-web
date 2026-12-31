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
                    @if (($user->isMember() || $user->waits()) && $joining !== $user->id) <p><button class="link min-h-11 cursor-pointer" wire:click="startJoining({{ $user->id }})">{{ $user->person ? __('Change the name') : __('Join to a name') }}</button></p> @endif
                    </div>
                </div>
                @unless ($self || $user->waits())
                    <div>
                        <label for="role-{{ $user->id }}" class="mb-1 block text-soft">{{ __('Task') }}</label>
                        <select id="role-{{ $user->id }}" class="field" wire:change="setRole({{ $user->id }}, $event.target.value)">
                            @foreach ($roles as $value => $text) <option value="{{ $value }}" @selected($user->role->value === $value)>{{ $text }}</option> @endforeach
                        </select>
                    </div>
                @endunless
            </div>
            @if ($joining === $user->id)
                <div class="mt-4 border-t border-line pt-4" wire:key="join-{{ $user->id }}">@include('livewire.admin.access.join')</div>
            @endif
            @if ($user->role === App\Enums\Role::Custodian)
                <div class="mt-4 border-t border-line pt-4">
                    @include('livewire.admin.access.houses')
                </div>
            @endif
            @if ($user->waits())
                <p class="mt-3 flex flex-wrap items-center gap-x-4"><span class="font-semibold">{{ __('Waiting to be let in') }}</span> <a class="link inline-flex min-h-11 items-center" href="{{ route('requests', ['all' => 1]) }}#claim-{{ $user->claim->id }}">{{ __('Open their request') }}</a></p>
            @elseif (! $self)
                <p class="mt-3"><button class="link min-h-11 cursor-pointer" wire:click="setAccess({{ $user->id }}, {{ $user->isMember() ? 'false' : 'true' }})">{{ $user->isMember() ? __('Switch off their access') : __('Switch on their access') }}</button>
                    <span class="block">@if ($user->hasEnabledTwoFactorAuthentication() && ! $self) <button class="link min-h-11 cursor-pointer text-start" wire:click="stopTwoStep({{ $user->id }})" wire:confirm="{{ __('Switch off two-step sign-in for :name? Do this only when they asked you themselves, for example by phone.', ['name' => $user->name]) }}">{{ __('Switch off their two-step sign-in') }}</button> @endif</span></p>
            @endif
        </li>
    @endforeach
</ul>
