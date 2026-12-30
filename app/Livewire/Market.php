<?php

namespace App\Livewire;

use App\Enums\Trade;
use App\Livewire\Concerns\InMarket;
use App\Models\Shop;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** What relatives sell and do. The newest advert comes first, whichever house it is from. */
class Market extends Component
{
    use InMarket, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $trade = '';

    #[Url]
    public string $kind = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $viewer = auth()->user();
        $with = ['user.person', 'wares'];

        return view('livewire.market', [
            'shops' => Shop::shown()->search($this->search)
                ->when(Trade::tryFrom($this->trade), fn ($q, $trade) => $q->where('trade', $trade))
                ->when(in_array($this->kind, ['product', 'service'], true), fn ($q) => $q->whereHas('wares', fn ($w) => $w->where('kind', $this->kind)))
                ->with($with)->latest('id')->paginate(18),
            'mine' => Shop::where('user_id', $viewer->id)->latest('id')->get(),
            'stopped' => $viewer->decides() ? Shop::whereNotNull('stopped_at')->with($with)->latest('stopped_at')->limit(50)->get()->filter(fn (Shop $shop) => $shop->caredForBy($viewer)) : collect(),
        ])->title(__('Family market'));
    }
}
