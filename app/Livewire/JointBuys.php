<?php

namespace App\Livewire;

use App\Livewire\Concerns\InJointBuys;
use App\Models\JointBuy;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;

/** What relatives buy together. What ends first comes first. */
class JointBuys extends Component
{
    use InJointBuys, WithPagination;

    public function render()
    {
        $viewer = auth()->user();
        $with = ['user.person', 'shares.user.person'];

        return view('livewire.joint-buys', [
            'buys' => JointBuy::shown()->with($with)->orderBy('ends_on')->latest('id')->paginate(18),
            'mine' => JointBuy::where(fn (Builder $q) => $q->where('user_id', $viewer->id)->orWhereHas('shares', fn (Builder $q) => $q->where('user_id', $viewer->id)))->with('shares')->latest('id')->limit(20)->get()
                ->filter(fn (JointBuy $buy) => $buy->seenBy($viewer)),
            'stopped' => $viewer->decides() ? JointBuy::whereNotNull('stopped_at')->with('user.person')->latest('stopped_at')->limit(50)->get()->filter(fn (JointBuy $buy) => $buy->caredForBy($viewer)) : collect(),
        ])->title(__('Buy together'));
    }
}
