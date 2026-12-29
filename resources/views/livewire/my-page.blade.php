@php($parts = [
    'phone' => [__('Phone'), 'tel'], 'email' => [__('Email that relatives can use'), 'email'], 'town' => [__('Town'), 'text'],
    'address' => [__('Address'), 'text'], 'birth_date' => [__('Date of birth'), 'date'],
])
<div class="mx-auto max-w-3xl px-4 py-10">
    <h1>{{ __('My page') }}</h1>
    @if ($person)
        <div class="mt-4 max-w-md"><x-person-link :person="$person" /></div>
        <p class="mt-3 flex flex-wrap gap-3">
            <a class="button-plain" href="{{ route('tree', ['show' => $person->record_no]) }}">{{ __('Show where I am') }}</a>
            <a class="button-plain" href="{{ route('people.suggest', $person) }}">{{ __('Correct my record') }}</a>
        </p>
    @else
        <p class="note mt-4">{{ __('Your account is not joined to a name in the record.') }}</p>
    @endif

    <form wire:submit="save" class="mt-10 space-y-5">
        <h2>{{ __('About me') }}</h2>
        <p class="text-soft">{{ __('All of this is optional. Only you see it until you choose someone else.') }} {{ __('Close family means parents, grandparents, children, grandchildren, brothers and sisters, husband or wife, aunts and uncles, nieces and nephews, and first cousins.') }}</p>
        @foreach ($parts as $part => [$label, $type])
            <div class="grid gap-x-4 gap-y-2 sm:grid-cols-[1fr_12rem]">
                <x-input name="profile.{{ $part }}" :type="$type" :label="$label" wire:model="profile.{{ $part }}" :dir="$type === 'text' ? 'auto' : 'ltr'" autocomplete="off" />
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
            <span role="status">{{ session('status') === __('Saved.') ? session('status') : '' }}</span>
        </div>
    </form>

    @if ($suggestions->isNotEmpty())
        <section class="mt-12">
            <h2>{{ __('Corrections I suggested') }}</h2>
            <ul class="mt-3 space-y-3">
                @foreach ($suggestions as $change)
                    <li class="card" wire:key="{{ $change->id }}">
                        <a class="link" href="{{ route('people.show', $change->person) }}">{{ $change->person->displayName() }}</a>
                        <p>{{ $change->summary() }}</p>
                        <p class="text-soft">{{ ['approved' => __('Approved'), 'refused' => __('Not changed'), 'elder' => __('With an elder')][$change->status] ?? __('Waiting') }}@if ($change->answer): <bdi>{{ $change->answer }}</bdi>@endif</p>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="mt-12">
        <h2>{{ __('Change my password') }}</h2>
        @if (session('status') === 'password-updated') <p class="note mt-3" role="status">{{ __('Your password was changed.') }}</p> @endif
        @if ($errors->updatePassword->any()) <p class="error" role="alert">{{ $errors->updatePassword->first() }}</p> @endif
        <form method="post" action="{{ route('user-password.update') }}" class="mt-4 max-w-md space-y-5">
            @csrf @method('put')
            <x-input name="current_password" type="password" :label="__('Password now')" autocomplete="current-password" required />
            <x-input name="password" type="password" :label="__('New password')" autocomplete="new-password" required />
            <x-input name="password_confirmation" type="password" :label="__('Repeat the new password')" autocomplete="new-password" required />
            <button class="button-plain">{{ __('Save the new password') }}</button>
        </form>
    </section>

    <section class="mt-12">
        <h2>{{ __('Delete my account') }}</h2>
        <p class="mt-2">{{ __('This removes your login and everything you wrote about yourself. It cannot be undone. Your name stays in the family record unless a custodian hides it.') }}</p>
        <form wire:submit="deleteAccount" class="mt-4 max-w-md space-y-4">
            <x-input name="delete_password" type="password" :label="__('Password, to be sure it is you')" wire:model="delete_password" autocomplete="current-password" required />
            <button class="button-plain text-alert">{{ __('Delete my account') }}</button>
        </form>
    </section>
</div>
