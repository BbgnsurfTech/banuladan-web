<x-admin :title="__('Parts of the site')" :intro="__('Switch on what your family uses. What you switch off leaves the menu, and nothing is deleted.')" :$done>
    <form wire:submit="save" class="panel max-w-2xl space-y-5">
        <fieldset class="space-y-5">
            <legend class="font-display text-xl font-bold">{{ __('Together') }}</legend>
            <x-tick :label="__('Family life')" :help="__('Members can share news, invite relatives to gatherings and show old photographs. When this is off, everything is kept but nobody sees it.')" wire:model="news" />
            <x-tick :label="__('Voices of the elders')" :help="__('Members can record what an elder tells, with who agreed and who may listen. When this is off, the recordings are kept but nobody hears them.')" wire:model="voices" />
            <div wire:show="voices" class="ps-8">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-input name="voices_size" type="number" min="1" max="200" :label="__('Largest recording, in MB')" wire:model="voices_size" />
                    <x-input name="voices_space" type="number" min="10" :label="__('Space for all recordings, in MB')" wire:model="voices_space" />
                </div>
                <p class="mt-2 text-soft">{{ __('Used now: :size. An hour that is recorded on the site takes about 15 MB.', ['size' => $used]) }}</p>
            </div>
            <x-tick :label="__('Family market')" :help="__('Members can advertise what they sell or do, and only members see it. When this is off, the adverts are kept but nobody sees them.')" wire:model="market" />
            <div wire:show="market" class="space-y-5 ps-8">
                <x-tick :label="__('Ask the family for something')" :help="__('Members write what they are looking for, and relatives make an offer that only the two of them read.')" wire:model="wants" />
                <x-tick :label="__('Buy together')" :help="__('Relatives join to buy a large amount for less. The site only counts who takes how much, and moves no money.')" wire:model="joint_buys" />
            </div>
            <x-tick :label="__('Suggestions for the site')" :help="__('Members type or speak what this site should do, and see what others suggested. Administrators answer on the same page. When this is off, everything is kept but nobody sees it.')" wire:model="ideas" />
            <x-tick :label="__('Support fund')" :help="__('A book of what relatives gave and what it helped with. Switch it on only when the elders have agreed. The site moves no money. Members see totals, and only elders and administrators see who was helped.')" wire:model="fund" />
            <div wire:show="fund" class="max-w-xs ps-8"><x-input name="currency" :label="__('Sign of the currency')" wire:model="currency" maxlength="5" /></div>
        </fieldset>
        <fieldset class="space-y-5 border-t border-line pt-5">
            <legend class="font-display text-xl font-bold">{{ __('Work and skills') }}</legend>
            <x-tick :label="__('Skills and workplaces')" :help="__('Members can write about their work, education and skills, and find each other by them. When this is off, what they wrote is kept but nobody sees it.')" wire:model="directory" />
            <x-tick :label="__('Ask members whether they have work')" :help="__('Everyone answers it when they join, and older members are asked once. Custodians see the answers of their houses, elders and administrators see all of them, on the page Who has work.')" wire:model="employment" />
            <x-tick :label="__('Opportunities and guidance')" :help="__('Members share jobs, scholarships and training, and can ask an experienced relative to guide them. Asking for guidance also needs the skills and workplaces. When this is off, everything is kept but nobody sees it.')" wire:model="opportunities" />
        </fieldset>
        <fieldset class="space-y-5 border-t border-line pt-5">
            <legend class="font-display text-xl font-bold">{{ __('The family record') }}</legend>
            <x-tick :label="__('Records office')" :help="__('Members see the open questions about the record and write what they know. When this is off, the questions and answers are kept but nobody sees them.')" wire:model="office" />
            <x-tick :label="__('Show who belongs through their mother')" :help="__('The tree and the pages of people say when someone belongs to the family through their mother, because the father is of another family. It changes nothing about what they may do.')" wire:model="through" />
            <x-tick :label="__('Save and share the tree')" :help="__('Members can make a picture or a PDF of the tree and send it to relatives. Such a file leaves the site with the names on it. Hidden names and photographs are never in it.')" wire:model="tree_export" />
        </fieldset>
        <button class="button">{{ __('Save') }}</button>
    </form>
</x-admin>
