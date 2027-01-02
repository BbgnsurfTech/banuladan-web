{{-- For those who look after the writer's house. The page needs the trait TakesDown. --}}
@props(['item'])
<section class="card">
    <h2>{{ __('For custodians') }}</h2>
    @if ($item->stopped_at)
        <button class="button-plain mt-4" wire:click="putBack">{{ __('Put it back') }}</button>
    @else
        <form wire:submit="takeDown" class="mt-3 space-y-4">
            <x-input name="reason" :label="__('Why should it go? The one who shared it reads this.')" wire:model="reason" dir="auto" maxlength="250" />
            <button class="button-plain">{{ __('Take it down') }}</button>
        </form>
    @endif
</section>
