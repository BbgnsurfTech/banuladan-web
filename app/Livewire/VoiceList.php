<?php

namespace App\Livewire;

use App\Livewire\Concerns\InVoices;
use App\Models\Person;
use App\Models\Recording;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** What the elders told in their own voice. */
class VoiceList extends Component
{
    use InVoices, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $language = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $viewer = auth()->user();
        $all = Recording::query()->heardBy($viewer);
        $languages = (clone $all)->distinct()->pluck('language')->all();
        $words = trim($this->search);
        $like = '%'.addcslashes($words, '%_\\').'%';

        return view('livewire.voice-list', [
            'voices' => $all->with(['person.parents', 'house'])
                ->when(in_array($this->language, Recording::LANGUAGES, true), fn ($q) => $q->where('language', $this->language))
                ->when($words !== '', fn ($q) => $q->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('about', 'like', $like)->orWhere('words', 'like', $like)
                    ->orWhereIn('person_id', Person::visibleTo($viewer)->search($words)->select('people.id'))))
                ->latest('id')->paginate(12),
            'languages' => ['' => __('All')] + array_intersect_key(Recording::languages(), array_flip($languages)),
        ])->title(__('Voices of the elders'));
    }
}
