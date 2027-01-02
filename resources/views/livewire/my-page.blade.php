@php($parts = [
    'phone' => [__('Phone'), 'tel'], 'email' => [__('Email that relatives can use'), 'email'], 'town' => [__('Town'), 'text'],
    'address' => [__('Address'), 'text'], 'birth_date' => [__('Date of birth'), 'date'],
])
<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center app:mt-0! app:flex-col app:items-center! app:gap-3 app:text-center">
            <x-face :name="$person?->displayName() ?? auth()->user()->name" :picture="$face" big />
            <div>
                <p>{{ __('My page') }}</p>
                <h1>{{ $person?->displayName() ?? auth()->user()->name }}</h1>
                @if ($latin = $person?->latinName()) <span class="latin text-white! app:text-center!">{{ $latin }}</span> @endif
                @if ($person) <div class="mt-1 text-lg [&_span]:text-white!"><x-child-of :$person :deep="true" /></div>
                @else <p class="mt-1 text-lg">{{ __('Your account is not joined to a name in the record.') }}
                    @if (auth()->user()->isAdmin()) <a class="inline-flex min-h-11 items-center underline underline-offset-4" href="{{ route('admin.access', ['join' => auth()->id()]) }}">{{ __('Join it to my name') }}</a> @else {{ __('An administrator can do that for you.') }} @endif</p> @endif
            </div>
        </div>
        @if ($person)
            <div class="mt-6 flex flex-wrap gap-3 app:mt-4 app:justify-center app:gap-2">
                <a class="button" href="{{ route('tree', ['show' => $person->record_no]) }}">{{ __('Show where I am') }}</a>
                <a class="button-light" href="{{ route('people.show', $person) }}">{{ __('See my page as others do') }}</a>
                <a class="button-light" href="{{ route('people.suggest', $person) }}">{{ __('Correct my record') }}</a>
            </div>
        @endif
    </div>
</section>
<x-relief />
<div class="mx-auto grid max-w-page items-start gap-8 px-4 py-10 lg:grid-cols-[minmax(0,1fr)_23rem]">
<div class="space-y-8">
    <x-my-book ended />
    @if ($drafts->isNotEmpty())
        <section class="panel" id="drafts">
            <h2>{{ __('My drafts') }}</h2>
            <p class="mt-1 text-soft">{{ __('You have not sent these yet. Only you see them. A draft that is not touched for :days days is deleted.', ['days' => App\Models\Draft::DAYS]) }}</p>
            <ul class="mt-3 divide-y divide-line">
                @foreach ($drafts as $draft)
                    <li class="flex flex-wrap items-center gap-x-5 gap-y-1 py-3" wire:key="draft-{{ $draft['id'] }}">
                        <div class="min-w-52 flex-1 wrap-anywhere"><span class="font-semibold"><bdi>{{ $draft['title'] }}</bdi></span>
                            @if ($draft['words'] !== '') <span class="block"><bdi>{{ $draft['words'] }}</bdi></span> @endif
                            <span class="block text-sm text-soft"><bdi>{{ $draft['at']->timezone(config('family.timezone'))->format('d/m/Y H:i') }}</bdi></span></div>
                        <a class="button-plain" href="{{ $draft['url'] }}">{{ __('Go on') }}<span class="sr-only"> {{ $draft['title'] }}</span></a>
                        <button type="button" class="link min-h-11 cursor-pointer" wire:click="removeDraft({{ $draft['id'] }})" wire:confirm="{{ __('Discard this draft? What you wrote here is lost.') }}">{{ __('Discard') }}<span class="sr-only"> {{ $draft['title'] }}</span></button>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="panel" id="picture" x-data="picture" x-on:keydown.escape="stop()">
        <h2>{{ __('My picture') }}</h2>
        <div class="mt-4 grid items-start gap-6 sm:grid-cols-[13rem_minmax(0,1fr)]">
            <div>
                <div x-show="! photo"><x-face :name="$person?->displayName() ?? auth()->user()->name" :picture="$face" class="huge" /></div>
                <div x-show="photo" x-cloak wire:ignore>
                    <canvas x-ref="canvas" width="512" height="512" tabindex="0" role="img" aria-label="{{ __('Your picture. Drag it, or use the arrow keys, to choose the part that shows.') }}" class="size-52 cursor-move touch-none rounded-full border-4 border-clay"
                        @pointerdown="hold($event)" @pointermove="drag($event)" @pointerup="held = null" @pointercancel="held = null" @keydown="move($event)"></canvas>
                    <label for="zoom" class="mt-3 block text-soft">{{ __('Larger or smaller') }}</label>
                    <input id="zoom" type="range" min="1" max="4" step="0.05" x-model.number="zoom" @input="draw()" class="min-h-11 w-52 accent-teal">
                </div>
            </div>
            <form @submit.prevent="save()" class="space-y-5">
                <div>
                    <input id="photo" type="file" accept="image/jpeg,image/png,image/webp" class="peer sr-only" @change="open($event)">
                    <label for="photo" class="button-plain peer-focus-visible:outline-3 peer-focus-visible:outline-clay">{{ $face ? __('Choose another photo') : __('Choose a photo') }}</label>
                    <p class="mt-2 text-soft" x-show="photo" x-cloak>{{ __('Drag the picture until your face is in the middle.') }}</p>
                    <p class="error" role="alert" x-show="wrong" x-cloak>{{ __('This picture could not be used. Try another one.') }}</p>
                    @error('picture') <p class="error" role="alert">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="picture_for" class="mb-1 block font-semibold">{{ __('Who may see my picture') }}</label>
                    <select id="picture_for" class="field" wire:model="picture_for">
                        <option value="" disabled>{{ __('Choose') }}</option>
                        @foreach (App\Enums\Audience::cases() as $audience) <option value="{{ $audience->value }}">{{ $audience->label() }}</option> @endforeach
                    </select>
                    @error('picture_for') <p class="error" role="alert">{{ $message }}</p> @enderror
                </div>
                <p class="text-soft">{{ __('Visitors without an account never see it.') }}</p>
                @if ($person)
                    <div class="note">
                        @if ($booked)
                            <p>{{ __('The family book prints your picture too, whoever you choose here. Relatives buy the book and pass it on.') }}</p>
                            <button type="button" class="link min-h-11 cursor-pointer" wire:click="printMe(false)">{{ __('Leave my picture out of the book') }}</button>
                        @else
                            <p>{{ __('Your picture is not printed in the family book.') }}</p>
                            <button type="button" class="link min-h-11 cursor-pointer" wire:click="printMe(true)">{{ __('Print it in the book') }}</button>
                        @endif
                    </div>
                @endif
                <div class="flex flex-wrap items-center gap-4">
                    <button class="button disabled:opacity-60" :disabled="busy" @if (! $face) x-show="photo" x-cloak @endif><span x-show="! busy">{{ __('Save my picture') }}</span><span x-show="busy" x-cloak>{{ __('Working on it') }} <bdi dir="ltr" x-show="part" x-text="part + '%'"></bdi></span></button>
                    <button type="button" class="link min-h-11 cursor-pointer" x-show="photo" x-cloak @click="stop()">{{ __('Cancel') }}</button>
                    @if ($face) <button type="button" class="link min-h-11 cursor-pointer" x-show="! photo" wire:click="removePicture" wire:confirm="{{ __('Remove your picture?') }}">{{ __('Remove my picture') }}</button> @endif
                </div>
            </form>
        </div>
    </section>

    @if ($person)
        <form wire:submit="saveBook" class="panel space-y-5" id="in-book">
            <h2>{{ __('In the family book') }}</h2>
            <p>{{ __('The family book shows the faces of members, with a few words about each. Your picture is printed in it, also when only some relatives may see it on the site, unless you take the mark away here. Relatives buy the book, print it and pass it on.') }}</p>
            <label class="flex min-h-11 items-center gap-3"><input type="checkbox" wire:model="in_book" class="size-5 shrink-0"> {{ __('Print my picture and these words in the family book') }}</label>
            <x-input name="brief" :label="__('A few words for the book, for example your work and your town')" wire:model="brief" dir="auto" maxlength="160" autocomplete="off" />
            <p class="text-soft">{{ __('You can change your mind at any time, but a book that is already printed stays as it is.') }}</p>
            <button class="button">{{ __('Save') }}</button>
        </form>
    @endif

    <form wire:submit="save" class="panel space-y-5">
        <h2>{{ __('About me') }}</h2>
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

    @if (config('family.employment'))
        <form wire:submit="saveEmployment" class="panel space-y-5" id="employment">
            <h2>{{ __('Do you have work at the moment?') }}</h2>
            <p class="text-soft">{{ __('The family asks so that relatives can help each other. The custodians of your house, the elders and the administrators see your answer. Change it when something changes.') }}</p>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-employment :label="__('My answer')" :note="false" wire:model="employment" />
                <x-select name="employment_for" :label="__('Who else may see it')" :options="['me' => __('Nobody else'), 'close' => __('Close family'), 'members' => __('All members')]" wire:model="employment_for" />
            </div>
            <button class="button">{{ __('Save') }}</button>
        </form>
    @endif

    @if (config('family.directory')) <livewire:my-work /> @endif

    @if ($suggestions->isNotEmpty())
        <section class="card">
            <h2>{{ __('Corrections I suggested') }}</h2>
            <ul class="mt-3 space-y-3">
                @foreach ($suggestions as $change)
                    <li class="rounded-lg bg-tint p-4" wire:key="{{ $change->id }}">
                        <a class="link" href="{{ route('people.show', $change->person) }}">{{ $change->person->displayName() }}</a>
                        <p>{{ $change->summary() }}</p>
                        @if ($left = $change->leftOut()) <p>{{ __('Not added: :names', ['names' => $left]) }}</p> @endif
                        <p class="text-soft">{{ ['approved' => __('Approved'), 'refused' => __('Not changed'), 'elder' => __('With an elder')][$change->status] ?? __('Waiting') }}@if ($change->answer): <bdi>{{ $change->answer }}</bdi>@endif</p>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

</div>
<div class="space-y-6">
    <section class="card">
        <h2>{{ __('Two-step sign-in') }}</h2>
        @if (auth()->user()->hasEnabledTwoFactorAuthentication())
            <p class="mt-2">{{ __('It is on. The site asks for a code from your phone after your password.') }}</p>
            <p class="mt-3"><a class="button-plain" href="{{ route('two-step') }}">{{ __('Recovery codes or a new phone') }}</a></p>
        @else
            <p class="mt-2">{{ auth()->user()->decides() ? __('Your account can change the family record. Protect it with a code from your phone, besides your password.') : __('Protect your account with a code from your phone, besides your password.') }}</p>
            <p class="mt-3"><a class="button-plain" href="{{ route('two-step') }}">{{ __('Switch it on') }}</a></p>
        @endif
    </section>

    <section class="card">
        <h2>{{ __('Passkeys') }}</h2>
        <p class="mt-2">{{ __('Sign in with your fingerprint, your face or the code of your phone, instead of your password.') }}</p>
        <p class="mt-3"><a class="button-plain" href="{{ route('passkeys') }}">{{ auth()->user()->hasPasskeysEnabled() ? __('See your passkeys') : __('Add a passkey') }}</a></p>
    </section>

    @if (App\Support\Push::on()) <livewire:phone-notes /> @endif

    @if (config('family.weekly'))
        <section class="card">
            <h2>{{ __('Weekly email') }}</h2>
            <p class="mt-2">{{ auth()->user()->weekly_email ? __('Once a week you get an email with what is new in the family. When nothing is new, no email comes.') : __('You get no weekly email. Switch it on to hear once a week what is new in the family.') }}</p>
            <p class="mt-3"><button type="button" class="button-plain" wire:click="switchWeekly">{{ auth()->user()->weekly_email ? __('Stop the weekly email') : __('Send me the weekly email') }}</button></p>
        </section>
    @endif

    <section class="card">
        <h2>{{ __('Change my password') }}</h2>
        @if ($errors->updatePassword->any()) <p class="error" role="alert">{{ $errors->updatePassword->first() }}</p> @endif
        <form method="post" action="{{ route('user-password.update') }}" class="mt-4 max-w-md space-y-5">
            @csrf @method('put')
            <x-input name="current_password" type="password" :label="__('Password now')" autocomplete="current-password" required />
            <x-input name="password" type="password" :label="__('New password')" autocomplete="new-password" required />
            <x-input name="password_confirmation" type="password" :label="__('Repeat the new password')" autocomplete="new-password" required />
            <button class="button-plain">{{ __('Save the new password') }}</button>
        </form>
    </section>

    <section class="card">
        <h2>{{ __('Delete my account') }}</h2>
        <p class="mt-2">{{ __('This removes your login and everything you wrote about yourself. It cannot be undone. Your name stays in the family record unless a custodian hides it.') }}</p>
        <form wire:submit="deleteAccount" class="mt-4 max-w-md space-y-4">
            <x-input name="delete_password" type="password" :label="__('Password, to be sure it is you')" wire:model="delete_password" autocomplete="current-password" required />
            <button class="button-plain text-alert">{{ __('Delete my account') }}</button>
        </form>
    </section>
</div>
</div>
</div>
