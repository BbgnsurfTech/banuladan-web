<div class="flex flex-1 flex-col"><x-gate compact :title="__('Ask to join')">
    @if (config('family.joining'))
    <p>{{ __('Tell us who you are. A custodian of the family will look for you in the record and let you in.') }}</p>
    <x-draft-note :from="$draftFrom" class="mt-4" />
    {{-- On a phone this is three short steps. On a wider screen everything stands on one page. The rest is in "joinSteps" in resources/js/app.js. --}}
    <form wire:submit="send" class="mt-6 grid gap-6 app:mt-5" x-data="joinSteps" x-on:keydown.enter="enter">
        @foreach ($steps = [__('Your family'), __('Help us know you'), __('Your account')] as $step => $name)
        <div class="grid gap-5 sm:grid-cols-2 *:sm:col-span-2" data-step="{{ $step }}" x-bind:class="{ 'app:hidden': step !== {{ $step }} }" wire:key="step-{{ $step }}">
            <div class="hidden app:block">
                <div class="grid grid-cols-3 gap-1.5" aria-hidden="true">@foreach ($steps as $bar => $_) <i @class(['h-1.5 rounded-full', $bar <= $step ? 'bg-frame' : 'bg-line'])></i> @endforeach</div>
                <p class="mt-3 text-sm text-soft">{{ __('Step :step of :count', ['step' => $step + 1, 'count' => count($steps)]) }}</p>
                <h2 tabindex="-1" class="mt-1 outline-none">{{ $name }}</h2>
            </div>
            @if ($step === 0)
            <x-input name="full_name" :label="__('Your full name')" wire:model="full_name" dir="auto" autocomplete="name" required />
            <x-input name="parents" :label="__('Your father\'s and mother\'s names')" wire:model="parents" dir="auto" required />
            <x-input name="grandparents" :label="__('Your grandparents\' names, if you know them')" wire:model="grandparents" dir="auto" />
            @elseif ($step === 1)
            <x-phone name="phone" key="phone" :label="__('Phone, so that a custodian can call you')" autocomplete="tel" />
            <x-textarea name="note" :label="__('Anything else that helps us know you')" wire:model="note" />
            @if (config('family.employment')) <x-employment wire:model="employment" /> @endif
            @else
            <x-input name="email" type="email" :label="__('Email')" wire:model="email" autocomplete="username" required />
            <x-input name="password" type="password" :label="__('Password')" narrow wire:model="password" autocomplete="new-password" required />
            <x-input name="password_confirmation" type="password" :label="__('Repeat the password')" narrow wire:model="password_confirmation" autocomplete="new-password" required />
            <x-adult />
            <p class="text-soft">{{ __('Only the custodians, elders and administrators see what you write here.') }} <a class="link" href="{{ route('privacy') }}">{{ __('Your privacy') }}</a></p>
            <button class="button hidden! app:inline-flex!">{{ __('Send') }}</button>
            @endif
            @if ($step < 2) <button type="button" class="button hidden! app:inline-flex!" x-on:click="next">{{ __('Next') }}</button> @endif
            @if ($step > 0) <button type="button" class="link hidden min-h-11 cursor-pointer app:block" x-on:click="go(step - 1)">{{ __('Back') }}</button> @endif
        </div>
        @endforeach
        <div class="flex flex-wrap items-center gap-5"><button class="button app:hidden!">{{ __('Send') }}</button><x-draft :parts="['full_name', 'parents', 'grandparents', 'country', 'phone', 'note', 'email']" :kept="$draftFrom" :later="false" /></div>
    </form>
    @else
        <p class="note text-lg">{{ __('New requests are closed for now. A custodian of the family can still send you a link to join.') }}</p>
    @endif
    <p class="mt-5">{{ __('Did a custodian send you a link? Open that link instead.') }}</p>
</x-gate></div>
