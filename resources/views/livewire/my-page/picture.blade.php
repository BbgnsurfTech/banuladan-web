<section class="panel" id="picture" x-data="picture" x-on:keydown.escape="stop()">
    <div class="grid items-start gap-6 sm:grid-cols-[13rem_minmax(0,1fr)]">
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
