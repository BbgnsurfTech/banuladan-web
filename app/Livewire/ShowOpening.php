<?php

namespace App\Livewire;

use App\Enums\Note;
use App\Livewire\Concerns\InOpportunities;
use App\Livewire\Concerns\Tells;
use App\Models\Opening;
use App\Notifications\FamilyMail;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ShowOpening extends Component
{
    use InOpportunities, Tells;

    #[Locked]
    public Opening $opening;

    public string $reason = '';

    public function hydrate(): void
    {
        $this->mount();
    }

    /** Checked on every action too, because it can be taken down while someone reads it. */
    public function mount(): void
    {
        $this->opening->load('user.person');
        abort_unless($this->opening->seenBy(auth()->user()), 404);
    }

    public function delete()
    {
        abort_unless($this->opening->belongsToViewer(auth()->user()), 403);
        $this->opening->delete();
        $this->sayNext(__('Deleted.'));

        return $this->redirectRoute('opportunities', navigate: true);
    }

    public function takeDown(): void
    {
        abort_unless($this->opening->caredForBy(auth()->user()), 403);
        $this->reason = trim($this->reason);
        $this->validate(['reason' => 'required|string|max:250'], ['reason.required' => __('Write a short reason. The one who shared it reads it.')]);
        $this->opening->update(['stopped_at' => now(), 'stopped_because' => $this->reason]);
        $this->reset('reason');
        $this->say(__('It is taken down. The one who shared it can read your reason.'));
        $opening = $this->opening;
        FamilyMail::deliver($opening->user, fn () => [
            'subject' => __('What you shared was taken down'),
            'lines' => [__('Members no longer see :title. The reason:', ['title' => $opening->title])],
            'quote' => $opening->stopped_because,
            'button' => __('Open it'),
            'url' => route('opportunities.show', $opening),
        ], [Note::Mine, fn () => __('What you shared was taken down')]);
    }

    public function putBack(): void
    {
        abort_unless($this->opening->caredForBy(auth()->user()), 403);
        $this->opening->update(['stopped_at' => null, 'stopped_because' => null]);
        $this->say(__('Members see it again.'));
    }

    public function render()
    {
        $viewer = auth()->user();

        return view('livewire.show-opening', [
            'own' => $this->opening->belongsToViewer($viewer),
            'cares' => $this->opening->caredForBy($viewer),
            'share' => 'https://wa.me/?text='.rawurlencode($this->opening->title."\n".route('opportunities.show', $this->opening)),
        ])->title($this->opening->title);
    }
}
