<?php

namespace App\Livewire;

use App\Enums\Trade;
use App\Livewire\Concerns\InMarket;
use App\Models\JointBuy;
use App\Models\Shop;
use App\Models\Want;
use App\Support\Matches;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** What relatives sell and do, what they look for and what they buy together. The newest advert comes first, whichever house it is from. */
class Market extends Component
{
    use InMarket, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $trade = '';

    #[Url]
    public string $kind = '';

    /** Only sellers that somebody recommends. */
    #[Url]
    public bool $praised = false;

    public function updated(): void
    {
        $this->resetPage();
    }

    public function choose(string $trade): void
    {
        $this->trade = $this->trade === $trade ? '' : $trade;
        $this->resetPage();
    }

    public function render()
    {
        $viewer = auth()->user();
        $with = ['user.person', 'wares', 'praises' => fn ($q) => $q->shown()->with('user.person')];
        $filtered = $this->search !== '' || $this->trade !== '' || $this->kind !== '' || $this->praised;
        $front = ! $filtered && $this->getPage() === 1;

        return view('livewire.market', [
            'shops' => Shop::shown()->search($this->search)
                ->when(Trade::tryFrom($this->trade), fn ($q, $trade) => $q->where('trade', $trade))
                ->when(in_array($this->kind, ['product', 'service'], true), fn ($q) => $q->whereHas('wares', fn ($w) => $w->where('kind', $this->kind)))
                ->when($this->praised, fn ($q) => $q->whereHas('praises', fn ($p) => $p->shown()))
                ->with($with)->latest('id')->paginate(18),
            'filtered' => $filtered,
            'talents' => Matches::talents($this->search, $viewer),
            'wants' => $front && config('family.wants') ? Want::shown()->where('user_id', '!=', $viewer->id)->with(['user.person', 'offers' => fn ($q) => $q->shown()])->latest('id')->limit(3)->get() : collect(),
            'buys' => $front && config('family.joint_buys') ? JointBuy::shown()->with(['user.person', 'shares.user.person'])->orderBy('ends_on')->limit(3)->get() : collect(),
            'mine' => Shop::where('user_id', $viewer->id)->latest('id')->get(),
            'stopped' => $viewer->decides() ? Shop::whereNotNull('stopped_at')->with($with)->latest('stopped_at')->limit(50)->get()->filter(fn (Shop $shop) => $shop->caredForBy($viewer)) : collect(),
        ])->title(__('Family market'));
    }
}
