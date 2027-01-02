<?php

namespace App\Livewire;

use App\Enums\Note;
use App\Livewire\Concerns\InVoices;
use App\Livewire\Concerns\KeepsDraft;
use App\Livewire\Concerns\SlowsDown;
use App\Livewire\Concerns\Tells;
use App\Models\Person;
use App\Models\Post;
use App\Models\Recording;
use App\Notifications\FamilyMail;
use App\Support\Voices;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use RuntimeException;

/** Adds a recording or changes one. The sound itself comes in parts through VoiceController, and "token" says which one it is. */
class EditVoice extends Component
{
    use InVoices, KeepsDraft, SlowsDown, Tells;

    private const FIELDS = ['speaker', 'token', 'seconds', 'title', 'language', 'day', 'about', 'words', 'audience', 'house', 'consent', 'consent_name', 'consent_on'];

    #[Locked]
    public ?Recording $recording = null;

    public ?int $speaker = null;

    public string $token = '';

    public int $seconds = 0;

    public string $title = '';

    public string $language = 'ha';

    public string $day = '';

    public string $about = '';

    public string $words = '';

    public string $audience = 'family';

    public string $house = '';

    public string $consent = 'self';

    public string $consent_name = '';

    public string $consent_on = '';

    public bool $agreed = false;

    public function mount(): void
    {
        if (! $this->recording?->exists) {
            $this->recording = null;
            $person = Person::visibleTo(auth()->user())->where('record_no', (int) request()->query('person'))->first();
            $this->speaker = $person?->id;
            $this->openDraft();

            return;
        }
        abort_unless($this->recording->keptBy(auth()->user()), 404);
        $this->fill([
            'speaker' => $this->recording->person_id, 'title' => $this->recording->title, 'language' => $this->recording->language, 'day' => (string) $this->recording->recorded_on?->format('Y-m-d'),
            'about' => (string) $this->recording->about, 'words' => (string) $this->recording->words, 'audience' => $this->recording->audience, 'house' => (string) $this->recording->house_id,
            'consent' => $this->recording->consent, 'consent_name' => (string) $this->recording->consent_name, 'consent_on' => $this->recording->consent_on->format('Y-m-d'),
        ]);
    }

    public function hydrate(): void
    {
        abort_if($this->recording && ! $this->recording->keptBy(auth()->user()), 404);
    }

    protected function draftForm(): ?string
    {
        return $this->recording ? null : 'voice-new';
    }

    protected function draftData(): ?array
    {
        return $this->token.trim($this->title.$this->about.$this->words) === '' ? null : $this->only(self::FIELDS);
    }

    protected function useDraft(array $data): void
    {
        $this->fill(array_intersect_key($data, array_flip(self::FIELDS)));
        if (! Voices::has(auth()->id(), $this->token)) {
            $this->reset('token', 'seconds');
        }
    }

    protected function startOver(): void
    {
        Voices::forget(auth()->id(), $this->token);
        $this->reset([...self::FIELDS, 'agreed']);
    }

    protected function afterDraft()
    {
        $this->sayNext($this->keptWords());

        return $this->redirectRoute('voices', navigate: true);
    }

    /** The recording that was just made is not good, so another one is made. */
    public function dropUpload(): void
    {
        Voices::forget(auth()->id(), $this->token);
        $this->reset('token', 'seconds');
        $this->storeDraft();
    }

    /** @return array<int, string> the houses that may be chosen: those of the writer, and the one that was chosen before */
    private function houses(): array
    {
        $houses = Post::housesFor(auth()->user());
        if ($old = $this->recording?->house) {
            $houses[$old->id] ??= $old->displayName();
        }

        return $houses;
    }

    public function save()
    {
        foreach (['title', 'about', 'words', 'consent_name'] as $part) {
            $this->$part = trim($this->$part);
        }
        $old = $this->recording;
        $viewer = auth()->user();
        $today = now(config('family.timezone'))->format('Y-m-d');
        $this->validate([
            'speaker' => ['required', fn ($attribute, $value, $fail) => $value === $old?->person_id || Person::visibleTo($viewer)->whereKey($value)->exists() ?: $fail(__('Choose who speaks.'))],
            'token' => [$old ? 'nullable' : 'required', fn ($attribute, $value, $fail) => Voices::has($viewer->id, $value) ?: $fail(__('The recording did not arrive. Please choose it again.'))],
            'title' => 'required|string|max:120',
            'language' => ['required', Rule::in(Recording::LANGUAGES)],
            'day' => 'nullable|date_format:Y-m-d|before_or_equal:'.$today,
            'about' => 'nullable|string|max:1000',
            'words' => 'nullable|string|max:20000',
            'audience' => ['required', Rule::in(Recording::AUDIENCES)],
            'house' => $this->audience === 'house' ? ['required', Rule::in(array_map(strval(...), array_keys($this->houses())))] : 'nullable',
            'consent' => 'required|in:self,family',
            'consent_name' => $this->consent === 'family' ? 'required|string|max:120' : 'nullable|string|max:120',
            'consent_on' => 'required|date_format:Y-m-d|before_or_equal:'.$today,
        ], [
            'speaker.required' => __('Choose who speaks.'), 'token.required' => __('Record something first, or choose a sound file.'), 'title.required' => __('Give it a title.'), 'house.*' => __('Choose the house.'),
            'consent_name.required' => __('Write who agreed for them.'), 'consent_on.*' => __('Write the day on which they agreed.'), 'day.*' => __('This day cannot be right.'),
        ]);

        $data = [
            'person_id' => $this->speaker, 'title' => $this->title, 'language' => $this->language, 'recorded_on' => $this->day ?: null, 'about' => $this->about ?: null, 'words' => $this->words ?: null,
            'audience' => $this->audience, 'house_id' => $this->audience === 'house' ? (int) $this->house : null,
            'consent' => $this->consent, 'consent_name' => $this->consent === 'family' ? $this->consent_name : null, 'consent_on' => $this->consent_on,
        ];
        // They agreed to one recording and to those who hear it. When either changes, they have to be asked again.
        $asks = ! $old || $this->token !== '' || (clone $old)->fill($data)->isDirty(['person_id', 'audience', 'house_id', 'consent', 'consent_name', 'consent_on']);
        if ($asks && ! $this->agreed) {
            throw ValidationException::withMessages(['agreed' => __('Ask first, and mark this only when they agreed.')]);
        }
        $old || $this->slowDown('voice-'.$viewer->id, 20, 'title');

        if ($this->token !== '') {
            try {
                $data += Voices::keep($viewer->id, $this->token) + ['seconds' => $this->seconds > 0 && $this->seconds < 86400 ? $this->seconds : null];
            } catch (RuntimeException $e) {
                throw ValidationException::withMessages(['token' => $e->getMessage()]);
            }
        }
        if ($old) {
            $file = $old->file;
            $old->update($data);
            isset($data['file']) && Voices::erase($file);
        } else {
            $this->forgetDraft();
            $this->recording = Recording::create($data + ['user_id' => $viewer->id]);
            $this->tellSpeaker();
        }
        $this->sayNext($old ? __('Saved.') : __('The recording is saved. May it be heard for a long time.'));

        return $this->redirectRoute('voices.show', $this->recording, navigate: true);
    }

    /** Someone with an account hears about a recording of their voice that another member added. */
    private function tellSpeaker(): void
    {
        $speaker = $this->recording->person->user;
        if (! $speaker?->isMember() || $speaker->is(auth()->user())) {
            return;
        }
        $recording = $this->recording;
        FamilyMail::deliver($speaker, fn () => [
            'subject' => __('A recording of your voice was added'),
            'lines' => [__(':name added the recording ":title".', ['name' => auth()->user()->shownName(), 'title' => $recording->title]), __('If you did not agree, or changed your mind, open it and delete it.')],
            'button' => __('Open the recording'),
            'url' => route('voices.show', $recording),
        ], [Note::Mine, fn () => __('A recording of your voice was added')]);
    }

    public function render()
    {
        return view('livewire.edit-voice', [
            'houses' => $this->houses(),
            'arrived' => $this->token !== '' && Voices::has(auth()->id(), $this->token),
        ])->title($this->recording ? __('Change the recording') : __('Add a recording'));
    }
}
