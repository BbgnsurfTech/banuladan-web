<div class="mx-auto max-w-page px-4 py-10 md:py-14">
    <p class="app:hidden"><a class="link inline-flex min-h-11 items-center" href="{{ route('requests') }}">{{ __('Back to the requests') }}</a></p>
    <h1 class="mt-3">{{ __('Fathers to fill in') }}</h1>
    <p class="mt-3 max-w-2xl">{{ __('The mothers of these children are of the family, but the father is not recorded. Once you fill him in, the site says by itself whether the children belong through their father or through their mother.') }}</p>
    <p class="mt-3 text-soft" role="status">{{ __('Mothers: :mothers. Children: :children.', ['mothers' => number_format($women->total()), 'children' => number_format($left)]) }}</p>
    @if ($women->isEmpty()) <p class="note mt-4 max-w-xl">{{ __('No father is missing. Thank you.') }}</p> @endif

    <ul class="mt-6 grid items-start gap-5 lg:grid-cols-2">
        @foreach ($women as $woman)
            @php($husbands = $woman->spouses())
            <li wire:key="mother-{{ $woman->id }}" @class(['panel', 'lg:col-span-2' => $mother === $woman->id])>
                <h2 class="text-xl"><a class="link" href="{{ route('people.show', $woman) }}">{{ $woman->displayName() }}</a></h2>
                <x-child-of :person="$woman" :deep="true" />
                <dl class="facts mt-4">
                    <dt class="text-soft">{{ __('Children') }} ({{ count($open[$woman->id]) }})</dt>
                    <dd>{{ implode(app()->getLocale() === 'ha-Arab' ? '، ' : ', ', array_map(fn ($id) => $names[$id]->displayName(), $open[$woman->id])) }}</dd>
                    @if ($husbands->isNotEmpty()) <dt class="text-soft">{{ __('Married to') }}</dt><dd>{{ $husbands->map->displayName()->implode(app()->getLocale() === 'ha-Arab' ? '، ' : ', ') }}</dd> @endif
                    @foreach ($woman->citations->where('about', 'spouse')->whereNotNull('quote') as $citation)
                        <dt class="text-soft">{{ __('The family list says of her husband') }}</dt><dd><bdi>{{ $citation->quote }}</bdi></dd>
                    @endforeach
                </dl>
                @if ($mother !== $woman->id)
                    <button type="button" class="button-plain mt-4" wire:click="choose({{ $woman->id }})">{{ __('Fill in the father') }}<span class="sr-only">, {{ $woman->displayName() }}</span></button>
                @else
                    <form wire:submit="save" class="mt-5 space-y-5 border-t border-line pt-5">
                        <fieldset>
                            <legend class="font-semibold">{{ __('He is the father of') }}</legend>
                            <div class="mt-2 grid gap-x-6 sm:grid-cols-2">
                                @foreach ($open[$woman->id] as $id)
                                    <label class="flex min-h-11 items-center gap-3"><input type="checkbox" class="size-5" wire:model="children" value="{{ $id }}"> {{ $names[$id]->displayName() }}</label>
                                @endforeach
                            </div>
                            <p class="text-sm text-soft">{{ __('If the children have different fathers, leave only his children ticked. Do the others after this.') }}</p>
                            @error('children') <p class="error" role="alert">{{ $message }}</p> @enderror
                        </fieldset>
                        <livewire:person-picker wire:model.live="father" :label="__('Look for him in the record first')" :key="'father-'.$woman->id" />
                        @unless ($father) <x-input name="name" :label="__('If he is not in the record, write his name')" wire:model="name" dir="auto" autocomplete="off" /> @endunless
                        @if ($alike->isNotEmpty())
                            <div class="note" role="status">
                                <p class="font-semibold">{{ __('These people in the record have the same name. Is he one of them?') }}</p>
                                <ul class="mt-2 space-y-2">
                                    @foreach ($alike as $one)
                                        <li wire:key="alike-{{ $one->id }}"><button type="button" class="link min-h-11 cursor-pointer text-start" wire:click="$set('father', {{ $one->id }})">{{ __('Yes, this one') }}<span class="sr-only">: {{ $one->displayName() }}</span></button> <span>{{ $one->displayName() }}</span><x-child-of :person="$one" :deep="true" /></li>
                                    @endforeach
                                </ul>
                                <p class="mt-2">{{ __('If not, press the button below once more.') }}</p>
                            </div>
                        @endif
                        <x-tick :label="__('Also record the two as husband and wife')" wire:model="married" />
                        <div class="flex flex-wrap gap-3">
                            <button class="button">{{ __('Record the father') }}</button>
                            <button type="button" class="button-plain" wire:click="close">{{ __('Cancel') }}</button>
                        </div>
                    </form>
                @endif
            </li>
        @endforeach
    </ul>
    @if ($women->hasPages())
        <div class="mt-8 flex flex-wrap items-center gap-4">
            @if (! $women->onFirstPage()) <button class="button-plain" wire:click="previousPage">{{ __('Previous') }}</button> @endif
            <span>{{ __('Page :page of :last', ['page' => $women->currentPage(), 'last' => $women->lastPage()]) }}</span>
            @if ($women->hasMorePages()) <button class="button-plain" wire:click="nextPage">{{ __('Next') }}</button> @endif
        </div>
    @endif
</div>
