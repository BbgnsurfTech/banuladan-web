<div class="pb-6">
    <x-hero :title="__('The family at a glance')" :intro="match (true) {
        ! $people => null,
        $whole => __('This is the whole family, from the founder down.'),
        (bool) $last => __('This is the line down to :name, with brothers, sisters and all descendants.', ['name' => $name]),
        default => __('This is the family of :name.', ['name' => $name]),
    }">
        @unless ($whole || ! $people) <a class="button-light" href="{{ route('tree.whole') }}">{{ __('The whole family') }}</a> @endunless
    </x-hero>
    @unless ($people) <div class="mx-auto max-w-page px-4"><p class="note mt-6">{{ __('There are no names in the record yet.') }}</p></div> @endunless
    @if ($people)
    <div wire:ignore class="mx-auto mt-5 max-w-page px-4" x-data="wholeTree(@js([
            'marks' => $marks, 'file' => $file, 'person' => route('people.show', '000'), 'family' => route('tree.whole', ['from' => '000']),
            'title' => config('family.name'),
            'about' => $whole ? __('Family tree') : ($last ? __('The line down to :name', ['name' => $name]) : __('The family of :name', ['name' => $name])),
            'day' => now(config('family.timezone'))->format('d/m/Y'),
            'size' => __('People: :people. Generations: :generations.'),
            'more' => __('A number beside someone: children who are recorded but not drawn there.'),
            'paper' => __('It fits on paper of size :size.'),
            'down' => __('It went to your downloads. Look there for :name.'),
            'kept' => __('Saved as :name, in the place you chose.'),
            'shared' => __('If you chose “Save to Files”, you find it in the app Files.'),
            'failed' => __('That did not work'),
            'heavy' => __('This phone or browser could not draw so many people at once. Choose fewer generations, or the family of one person.'),
        ]))">
        <script type="application/json" x-ref="people">{!! json_encode($people, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) !!}</script>
        {{-- The figures and colours are read from here, so that the drawing follows app.css. --}}
        <div x-ref="paint" hidden>
            @foreach (['m', 'f', ''] as $sex) <span data-figure="{{ $sex }}"><x-avatar :person="new App\Models\Person(['sex' => $sex])" /></span> @endforeach
            @foreach (['page', 'ink', 'soft', 'line', 'tint', 'clay', 'teal', 'hot'] as $color) <i data-color="{{ $color }}" style="color: var(--color-{{ $color }})"></i> @endforeach
        </div>
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="flex items-end gap-3">
                <div>
                    <label for="generations" class="mb-1 block font-semibold">{{ __('Generations') }}</label>
                    <select id="generations" class="field w-auto! min-w-24" x-model.number="depth" x-on:change="change">
                        <template x-for="n in deepest" :key="n"><option :value="n" :selected="n === depth" x-text="n === deepest ? @js(__('All')) + ' (' + n + ')' : n"></option></template>
                    </select>
                </div>
                <p class="pb-2 text-sm text-soft" role="status" x-text="summary"></p>
            </div>
            @if (config('family.tree_export'))
                <button type="button" class="button" x-on:click="sheet = ! sheet" :aria-expanded="sheet" aria-controls="take-away">{{ __('Save or share') }}</button>
            @endif
        </div>
        @if (config('family.tree_export'))
        <div id="take-away" x-show="sheet" x-cloak class="note mt-3">
            <p class="font-semibold">{{ __('Everyone drawn below will be in it, not only the part you have zoomed to.') }}</p>
            <p class="mt-1">{{ __('It shows real names, so send it only to your relatives. Hidden names stay hidden, and photographs of members are left out.') }}</p>
            <p class="mt-1" x-show="tiny">{{ __('There are many people, so the names will be very small in a picture. The PDF is sharper. For large names choose fewer generations, or the family of one person.') }}</p>
            <div class="mt-3 flex flex-wrap gap-3">
                <button type="button" class="button" :disabled="making" x-on:click="make('picture')">{{ __('Make a picture') }}</button>
                <button type="button" class="button-plain" :disabled="making" x-on:click="make('pdf')">{{ __('Make a PDF') }}</button>
            </div>
            <p class="mt-3 font-semibold" role="status" x-text="making ? @js(__('It is being drawn…')) : (file ? @js(__('It is ready.')) : '')"></p>
            <div x-show="file" class="mt-1">
                <p class="text-soft"><bdi dir="ltr" class="wrap-anywhere" x-text="file?.name"></bdi> <bdi dir="ltr" class="whitespace-nowrap" x-text="weight"></bdi> <span x-text="paper"></span></p>
                <div class="mt-3 flex flex-wrap gap-3">
                    <button type="button" class="button" x-show="! apple || ! sharing" x-on:click="save">{{ __('Save') }}</button>
                    <button type="button" :class="apple ? 'button' : 'button-plain'" x-show="sharing" x-on:click="share"><span x-text="apple ? @js(__('Save or share')) : @js(__('Share'))"></span></button>
                </div>
                <img x-show="preview" :src="preview" alt="{{ __('The picture of the family tree') }}" class="mt-4 max-h-60 max-w-full rounded-lg border border-line">
            </div>
            <p class="wrap-anywhere" :class="told && 'mt-3'" role="status" x-text="told"></p>
            <p class="error" role="alert" x-text="wrong"></p>
        </div>
        @endif
        <div class="whole-tree" x-ref="box">
            <canvas x-ref="canvas" tabindex="0" role="img" :aria-label="@js(__('A drawing of the family. Use the arrow keys to move, and plus and minus to zoom. The page Family tree has the same names as text.')) + ' ' + summary"></canvas>
            <div class="whole-tree-tools">
                <button type="button" x-on:click="zoom(1.5)" aria-label="{{ __('Zoom in') }}" title="{{ __('Zoom in') }}"><x-icon name="plus" /></button>
                <button type="button" x-on:click="zoom(1 / 1.5)" aria-label="{{ __('Zoom out') }}" title="{{ __('Zoom out') }}"><x-icon name="minus" /></button>
                <button type="button" x-on:click="fit(true)" aria-label="{{ __('See everyone') }}" title="{{ __('See everyone') }}"><x-icon name="whole" /></button>
            </div>
            <div class="whole-tree-one" x-show="one" x-cloak>
                <p class="font-semibold wrap-anywhere" role="status" x-text="one?.name"></p>
                <p class="flex flex-wrap gap-x-4">
                    <a class="link inline-flex min-h-11 items-center" :href="one?.page">{{ __('Open their page') }}</a>
                    <a class="link inline-flex min-h-11 items-center" x-show="one?.family" :href="one?.family || '#'">{{ __('Show only this family') }}</a>
                </p>
                <button type="button" class="absolute end-1 top-1 grid size-11 cursor-pointer place-items-center" x-on:click="choose(null)" aria-label="{{ __('Close') }}"><x-icon name="close" class="size-5!" /></button>
            </div>
        </div>
        <p class="mt-3 text-sm text-soft">{{ __('Move it with one finger, and zoom with two fingers, the wheel of the mouse or the buttons. Press someone to open their page or to see only their family.') }} {{ __('A number beside someone: children who are recorded but not drawn there.') }}</p>
    </div>
    <div class="mx-auto max-w-page px-4">
        <div class="mt-5 flex flex-wrap items-end gap-3">
            <div class="w-full max-w-md"><livewire:person-picker wire:model.live="find" :label="__('Show only the family of')" key="find" /></div>
            <a class="button-plain" href="{{ $whole ? route('tree') : route('tree', ['show' => $last ?? $people[0][0]]) }}">{{ __('Back to the tree') }}</a>
        </div>
    </div>
    @endif
</div>
