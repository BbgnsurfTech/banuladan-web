@php($texts = [
    'work' => [__('Work'), __('Add work'), __('For example nurse, tailor or teacher'), __('What do you do there?'), __('Workplace or business')],
    'education' => [__('Education'), __('Add education'), __('For example Accounting or Tahfiz'), __('What did you study?'), __('School or university')],
    'skill' => [__('Skills'), __('Add skills'), __('For example first aid or Arabic'), __('Skill'), null],
])
<section class="panel" id="work">
    <h2>{{ __('Work, education and skills') }}</h2>
    @if (! $person)
        <p class="mt-3">{{ __('Once your account is joined to your name, you can write here what you do and what you know.') }}</p>
    @else
        <p class="mt-3 text-soft">{{ __('Relatives can find you by what you write here. Nobody is listed until they write something, and you can change or remove it at any time.') }} <a class="link" href="{{ route('skills') }}">{{ __('Open the directory') }}</a></p>
        @if ($person->name_hidden) <p class="note mt-4">{{ __('Your name is hidden, so other members do not find you in the directory.') }}</p> @endif

        @if ($ai) <livewire:tell-skills key="tell" /> @endif

        @foreach ($texts as $which => [$title, $add, $example, $ask, $where])
            <div class="mt-7 border-t border-line pt-5" wire:key="{{ $which }}">
                <h3 class="text-xl font-semibold">{{ $title }}</h3>
                @if ($all = $talents[$which] ?? null)
                    <ul class="mt-2 divide-y divide-line">
                        @foreach ($all as $talent)
                            <li class="flex flex-wrap items-center gap-x-5 py-2" wire:key="mine-{{ $talent->id }}">
                                <div class="min-w-52 flex-1"><x-talent :$talent /> <span class="block text-sm text-soft">{{ __('Who sees it') }}: {{ $talent->audience->label() }}</span>
                                    @if (in_array((string) $talent->id, $drafts, true) && $editing !== $talent->id) <span class="block text-sm font-semibold">{{ __('You have changes that are not saved. Press Change to go on.') }}</span> @endif</div>
                                <button type="button" class="link min-h-11 cursor-pointer" wire:click="edit({{ $talent->id }})">{{ __('Change') }}<span class="sr-only"> {{ $talent->name }}</span></button>
                                <button type="button" class="link min-h-11 cursor-pointer" wire:click="remove({{ $talent->id }})" wire:confirm="{{ __('Remove “:name” from this page?', ['name' => $talent->name]) }}">{{ __('Remove') }}<span class="sr-only"> {{ $talent->name }}</span></button>
                            </li>
                        @endforeach
                    </ul>
                @endif
                @if ($kind === $which)
                    <form wire:submit="save" class="mt-4 space-y-5 rounded-2xl bg-tint p-4" wire:key="form-{{ $which }}-{{ $editing }}" x-data x-init="$el.querySelector('input')?.focus()">
                        <x-draft-note :from="$draftFrom" class="bg-page!" />
                        <datalist id="known-names">@foreach ($knownNames as $name) <option value="{{ $name }}"></option> @endforeach</datalist>
                        <datalist id="known-places">@foreach ($knownPlaces as $place) <option value="{{ $place }}"></option> @endforeach</datalist>
                        @if ($names)
                            <div class="space-y-3">
                                @foreach ($names as $line => $name)
                                    <div class="flex items-end gap-3" wire:key="{{ $line }}" @if (! $loop->first && $loop->last) x-data x-init="$el.querySelector('input').focus()" @endif>
                                        <div class="min-w-0 flex-1"><x-input name="names.{{ $line }}" :label="__('Skill :number', ['number' => $loop->iteration])" wire:model="names.{{ $line }}" list="known-names" dir="auto" autocomplete="off" maxlength="80" :placeholder="$loop->first ? $example : ''" /></div>
                                        @if (count($names) > 1) <button type="button" class="link min-h-11 cursor-pointer" wire:click="dropName('{{ $line }}')">{{ __('Remove') }}<span class="sr-only"> {{ $loop->iteration }}</span></button> @endif
                                    </div>
                                @endforeach
                                @if (count($names) < App\Livewire\MyWork::LINES)
                                    <button type="button" class="button-plain w-full" wire:click="addName"><span aria-hidden="true" class="me-2 text-xl leading-none">+</span>{{ __('Add another skill') }}</button>
                                @endif
                            </div>
                        @else
                            <x-input name="entry.name" :label="$ask" wire:model="entry.name" list="known-names" dir="auto" autocomplete="off" maxlength="80" :placeholder="$example" required />
                        @endif
                        @if ($which === 'education') <x-select name="entry.level" :label="__('Level')" :options="['' => __('Choose')] + App\Enums\Level::options()" wire:model="entry.level" /> @endif
                        <x-select name="entry.field" :label="$names && count($names) > 1 ? __('What are they about?') : __('What is it about?')" :options="['' => __('Choose')] + App\Enums\Field::options()" wire:model="entry.field" />
                        @if ($where)
                            <div class="grid gap-5 sm:grid-cols-2">
                                <x-input name="entry.place" :label="$where" wire:model="entry.place" list="known-places" dir="auto" autocomplete="off" maxlength="80" />
                                <x-input name="entry.town" :label="__('Town and country')" wire:model="entry.town" dir="auto" autocomplete="off" maxlength="80" />
                            </div>
                            <x-tick :label="$which === 'work' ? __('I work there now') : __('I am still learning there')" wire:model="entry.current" />
                            <div class="grid grid-cols-2 gap-5">
                                <x-input name="entry.from_year" :label="__('From year')" wire:model="entry.from_year" inputmode="numeric" maxlength="4" autocomplete="off" />
                                <div wire:show="! entry.current"><x-input name="entry.to_year" :label="$which === 'work' ? __('To year') : __('Year finished')" wire:model="entry.to_year" inputmode="numeric" maxlength="4" autocomplete="off" /></div>
                            </div>
                        @endif
                        <x-select name="entry.audience" :label="__('Who sees it')" :options="collect(App\Enums\Audience::cases())->mapWithKeys(fn ($a) => [$a->value => $a->label()])->all()" wire:model="entry.audience" />
                        <div class="flex flex-wrap items-center gap-4">
                            <button class="button">{{ __('Save') }}</button>
                            <x-draft :parts="['entry', 'names']" :kept="$draftFrom" cancel="leave" />
                        </div>
                    </form>
                @else
                    <button type="button" class="button-plain mt-3" wire:click="write('{{ $which }}')"><span aria-hidden="true" class="me-2 text-xl leading-none">+</span>{{ in_array($which, $drafts, true) ? __('Go on with the draft') : $add }}</button>
                @endif
            </div>
        @endforeach

        <form wire:submit="saveAdvice" class="mt-7 space-y-4 border-t border-line pt-5">
            <h3 class="text-xl font-semibold">{{ __('Helping relatives') }}</h3>
            <x-tick :label="__('Relatives may ask me for advice')" :help="__('The directory then shows that you are open to giving advice. They reach you with the phone number or email that you share under “About me”.')" wire:model="advises" />
            <div wire:show="advises"><x-input name="advice" :label="__('What about?')" wire:model="advice" dir="auto" autocomplete="off" maxlength="200" :placeholder="__('For example choosing a university, or starting a small business')" /></div>
            <button class="button-plain">{{ __('Save') }}</button>
        </form>
    @endif
</section>
