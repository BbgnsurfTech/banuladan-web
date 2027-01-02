<x-admin :title="__('Site settings')" :$done>
    <form wire:submit="save" class="panel max-w-2xl space-y-5">
        <x-input name="name" :label="__('Name of the family, as the site shows it')" wire:model="name" required />
        <x-select name="locale" :label="__('First language for visitors')" :options="array_map(fn ($l) => $l['label'], config('family.locales'))" wire:model="locale" />
        <x-select name="timezone" :label="__('Time zone')" :options="array_combine($zones, $zones)" wire:model="timezone" />
        <x-tick :label="__('People may ask to join')" :help="__('When this is off, only someone with an invitation can open an account.')" wire:model="joining" />
        <x-tick :label="__('People who ask to join choose their own name')" :help="__('Once their email is confirmed, they look for themselves in the family tree. They see only names, but of the whole family, before anyone has confirmed who they are. A custodian still decides. When this is off, a custodian looks for the name.')" wire:model="choosing" />
        <x-select name="two_step" :label="__('Who must use two-step sign-in?')" :options="['none' => __('Nobody must, everybody may'), 'admins' => __('Administrators'), 'deciders' => __('Custodians, elders and administrators')]" wire:model="two_step" />
        <x-tick :label="__('Family life')" :help="__('Members can share news, invite relatives to gatherings and show old photographs. When this is off, everything is kept but nobody sees it.')" wire:model="news" />
        <x-tick :label="__('Family market')" :help="__('Members can advertise what they sell or do, and only members see it. When this is off, the adverts are kept but nobody sees them.')" wire:model="market" />
        <x-tick :label="__('Skills and workplaces')" :help="__('Members can write about their work, education and skills, and find each other by them. When this is off, what they wrote is kept but nobody sees it.')" wire:model="directory" />
        <x-tick :label="__('Ask members whether they have work')" :help="__('Everyone answers it when they join, and older members are asked once. Custodians see the answers of their houses, elders and administrators see all of them, on the page Who has work.')" wire:model="employment" />
        <x-tick :label="__('Opportunities and guidance')" :help="__('Members share jobs, scholarships and training, and can ask an experienced relative to guide them. Asking for guidance also needs the skills and workplaces. When this is off, everything is kept but nobody sees it.')" wire:model="opportunities" />
        <x-tick :label="__('Suggestions for the site')" :help="__('Members type or speak what this site should do, and see what others suggested. Administrators answer on the same page. When this is off, everything is kept but nobody sees it.')" wire:model="ideas" />
        <x-tick :label="__('Support fund')" :help="__('A book of what relatives gave and what it helped with. Switch it on only when the elders have agreed. The site moves no money. Members see totals, and only elders and administrators see who was helped.')" wire:model="fund" />
        <div wire:show="fund" class="max-w-xs ps-8"><x-input name="currency" :label="__('Sign of the currency')" wire:model="currency" maxlength="5" /></div>
        <x-tick :label="__('Show who belongs through their mother')" :help="__('The tree and the pages of people say when someone belongs to the family through their mother, because the father is of another family. It changes nothing about what they may do.')" wire:model="through" />
        <x-tick :label="__('Records office')" :help="__('Members see the open questions about the record and write what they know. When this is off, the questions and answers are kept but nobody sees them.')" wire:model="office" />
        <x-tick :label="__('Voices of the elders')" :help="__('Members can record what an elder tells, with who agreed and who may listen. When this is off, the recordings are kept but nobody hears them.')" wire:model="voices" />
        <div wire:show="voices" class="ps-8">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input name="voices_size" type="number" min="1" max="200" :label="__('Largest recording, in MB')" wire:model="voices_size" />
                <x-input name="voices_space" type="number" min="10" :label="__('Space for all recordings, in MB')" wire:model="voices_space" />
            </div>
            <p class="mt-2 text-soft">{{ __('Used now: :size. An hour that is recorded on the site takes about 15 MB.', ['size' => $used]) }}</p>
        </div>
        <x-input name="calling_code" :label="__('Country code for phone numbers')" wire:model="calling_code" inputmode="numeric" required />
        <fieldset class="space-y-4 border-t border-line pt-5">
            <legend class="font-display text-xl font-bold">{{ __('Your privacy') }}</legend>
            <p class="text-soft">{{ __('Everybody can open this page, also without an account.') }} <a class="link" href="{{ route('privacy') }}">{{ __('Look at the page') }}</a></p>
            <x-input name="privacy_days" type="number" min="1" max="90" :label="__('Days within which a question about privacy is answered')" wire:model="privacy_days" />
            <x-input name="privacy_contact" :label="__('Whom people can also speak to: a name, and a phone number or email. Everybody can read it.')" wire:model="privacy_contact" maxlength="200" dir="auto" />
        </fieldset>
        <fieldset class="border-t border-line pt-5">
            <legend class="font-display text-xl font-bold">{{ __('What the family calls its relatives') }}</legend>
            <p class="mt-1 text-soft">{{ __('The relationship page shows these words next to the English ones. Leave a word empty to show only the English.') }}</p>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                @foreach ($labels as $key => $label)
                    <x-input name="words.{{ $key }}" :$label wire:model="words.{{ $key }}" maxlength="40" />
                @endforeach
            </div>
        </fieldset>
        <button class="button">{{ __('Save') }}</button>
    </form>
</x-admin>
