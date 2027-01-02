<?php

namespace App\Livewire;

use App\Enums\Trade;
use App\Livewire\Concerns\InWants;
use App\Models\Want;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** What relatives are looking for. What is needed first comes first, and then the newest. */
class Wanted extends Component
{
    use InWants, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $trade = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $viewer = auth()->user();

        return view('livewire.wanted', [
            'wants' => Want::shown()->search($this->search)->when(Trade::tryFrom($this->trade), fn ($q, $trade) => $q->where('trade', $trade))
                ->with(['user.person', 'offers' => fn ($q) => $q->shown()])->orderByRaw('ends_on is null')->orderBy('ends_on')->latest('id')->paginate(18),
            'mine' => Want::where('user_id', $viewer->id)->with(['offers' => fn ($q) => $q->shown()])->latest('id')->limit(20)->get(),
            'stopped' => $viewer->decides() ? Want::whereNotNull('stopped_at')->with('user.person')->latest('stopped_at')->limit(50)->get()->filter(fn (Want $want) => $want->caredForBy($viewer)) : collect(),
        ])->title(__('Relatives are looking for'));
    }
}
