<?php

namespace App\Livewire;

use App\Enums\Chance;
use App\Enums\Field;
use App\Livewire\Concerns\InOpportunities;
use App\Models\Guidance;
use App\Models\Opening;
use App\Support\Text;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Jobs, scholarships and training. What closes first comes first, and then the newest. */
class Opportunities extends Component
{
    use InOpportunities, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $kind = '';

    #[Url]
    public string $field = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $viewer = auth()->user();
        $words = array_filter(explode(' ', Text::fold($this->search)), filled(...));

        return view('livewire.opportunities', [
            'openings' => Opening::shown()->with('user.person')
                ->when(Chance::tryFrom($this->kind), fn ($q, $kind) => $q->where('kind', $kind))
                ->when(Field::tryFrom($this->field), fn ($q, $field) => $q->where('field', $field))
                ->when($words, function ($q, $words) {
                    foreach ($words as $word) {
                        $q->where('search_text', 'like', '% '.addcslashes($word, '%_\\').'%');
                    }
                })
                ->orderByRaw('closes_on is null')->orderBy('closes_on')->latest('id')->paginate(18),
            'mine' => Opening::where('user_id', $viewer->id)->latest('id')->limit(20)->get(),
            'stopped' => $viewer->decides() ? Opening::whereNotNull('stopped_at')->with('user.person')->latest('stopped_at')->limit(50)->get()->filter(fn (Opening $opening) => $opening->caredForBy($viewer)) : collect(),
            'asked' => Guidance::where('guide_id', $viewer->id)->where('status', 'waiting')->count(),
            'filtered' => $this->search !== '' || $this->kind !== '' || $this->field !== '',
        ])->title(__('Opportunities'));
    }
}
