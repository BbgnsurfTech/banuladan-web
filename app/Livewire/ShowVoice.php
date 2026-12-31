<?php

namespace App\Livewire;

use App\Livewire\Concerns\InVoices;
use App\Livewire\Concerns\Tells;
use App\Models\Recording;
use App\Support\Voices;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ShowVoice extends Component
{
    use InVoices, Tells;

    #[Locked]
    public Recording $recording;

    /** Checked on every action too, because the elder can change their mind while someone listens. */
    public function mount(): void
    {
        $this->look();
    }

    public function hydrate(): void
    {
        $this->look();
    }

    private function look(): void
    {
        $this->recording->load(['person.parents', 'user.person', 'house']);
        abort_unless($this->recording->heardByViewer(auth()->user()), 404);
    }

    public function delete()
    {
        abort_unless($this->recording->keptBy(auth()->user()), 403);
        $this->recording->delete();
        $this->sayNext(__('The recording is deleted.'));

        return $this->redirectRoute('voices', navigate: true);
    }

    public function render()
    {
        return view('livewire.show-voice', [
            'keeps' => $this->recording->keptBy(auth()->user()),
            'there' => is_file(Voices::path($this->recording->file)),
        ])->title($this->recording->title);
    }
}
