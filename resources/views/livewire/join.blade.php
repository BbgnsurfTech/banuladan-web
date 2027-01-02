<div class="flex flex-1 flex-col"><x-gate :title="__('Ask to join')">
    @if (config('family.joining'))
    <p>{{ __('Tell us who you are. A custodian of the family will look for you in the record and let you in.') }}</p>
    <x-draft-note :from="$draftFrom" class="mt-4" />
    <form wire:submit="send" class="mt-6 grid gap-5 sm:grid-cols-2 *:sm:col-span-2">
        <x-input name="full_name" :label="__('Your full name')" wire:model="full_name" dir="auto" autocomplete="name" required />
        <x-input name="parents" :label="__('Your father\'s and mother\'s names')" wire:model="parents" dir="auto" required />
        <x-input name="grandparents" :label="__('Your grandparents\' names, if you know them')" wire:model="grandparents" dir="auto" />
        <x-phone name="phone" key="phone" :label="__('Phone, so that a custodian can call you')" autocomplete="tel" />
        <x-textarea name="note" :label="__('Anything else that helps us know you')" wire:model="note" />
        @if (config('family.employment')) <x-employment wire:model="employment" /> @endif
        <x-input name="email" type="email" :label="__('Email')" wire:model="email" autocomplete="username" required />
        <x-input name="password" type="password" :label="__('Password')" narrow wire:model="password" autocomplete="new-password" required />
        <x-input name="password_confirmation" type="password" :label="__('Repeat the password')" narrow wire:model="password_confirmation" autocomplete="new-password" required />
        <x-adult />
        <p class="text-soft">{{ __('Only the custodians, elders and administrators see what you write here.') }} <a class="link" href="{{ route('privacy') }}">{{ __('Your privacy') }}</a></p>
        <div class="flex flex-wrap items-center gap-5"><button class="button">{{ __('Send') }}</button><x-draft :parts="['full_name', 'parents', 'grandparents', 'country', 'phone', 'note', 'email']" :kept="$draftFrom" :later="false" /></div>
    </form>
    @else
        <p class="note text-lg">{{ __('New requests are closed for now. A custodian of the family can still send you a link to join.') }}</p>
    @endif
    <p class="mt-5">{{ __('Did a custodian send you a link? Open that link instead.') }}</p>
</x-gate></div>
