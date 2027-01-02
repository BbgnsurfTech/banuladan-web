{{-- The kinds of business as round buttons. The page needs $trade and choose(). --}}
@props(['trade'])
<div role="group" aria-label="{{ __('Kind of business') }}" class="trades" data-trades>
    @foreach (App\Enums\Trade::cases() as $one)
        <button type="button" wire:key="trade-{{ $one->value }}" wire:click="choose('{{ $one->value }}')" aria-pressed="{{ $trade === $one->value ? 'true' : 'false' }}"><span><x-trade-icon :trade="$one" /></span>{{ $one->label() }}</button>
    @endforeach
</div>
